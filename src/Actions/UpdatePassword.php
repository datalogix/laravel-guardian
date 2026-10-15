<?php

namespace Datalogix\Guardian\Actions;

use Datalogix\Guardian\Actions\Contracts\HasValidationRules;
use Datalogix\Guardian\Exceptions\PasswordChangeException;
use Datalogix\Guardian\Exceptions\UnsupportedAuthGuardException;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\NewPasswordRules;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Timebox;

/**
 * Unless the user just confirmed who they are another way than the password, it asks for the current one:
 * that is how a user who signed up another way, and never knew it, chooses one.
 */
class UpdatePassword implements HasValidationRules
{
    use Concerns\HasRateLimiter;
    use Concerns\SavesNewPassword;

    /**
     * How long a confirmation another way than the password stands for the current password.
     */
    public const OTHER_CONFIRMATION_SECONDS = 600;

    public function __invoke(array $data = []): void
    {
        $auth = Guardian::auth();
        $user = $auth->user();

        if (! $user instanceof Model) {
            throw PasswordChangeException::invalidCurrentPassword();
        }

        $maxAttempts = Guardian::getPasswordUpdateFeature()->getMaxAttempts();
        $throttleKey = $this->throttleKey($auth->id(), includeIp: false);

        $this->reserveAttempt(
            $throttleKey,
            $maxAttempts,
            // Under the new password: the current one is not asked for after confirming another way.
            fn (int $seconds) => throw PasswordChangeException::rateLimited($seconds, static::currentPasswordIsOptional() ? 'password' : 'current_password')
        );

        $skipsCurrentPassword = static::currentPasswordIsOptional();

        if (! $skipsCurrentPassword && ! $this->currentPasswordIsValid($user, (string) ($data['current_password'] ?? ''))) {
            throw PasswordChangeException::invalidCurrentPassword();
        }

        $this->saveNewPassword($user, (string) ($data['password'] ?? ''));

        // Once: the next change asks for the password just chosen.
        if ($skipsCurrentPassword) {
            Guardian::markPasswordConfirmed();
        }

        $this->clearRateLimiterIfThrottled($throttleKey, $maxAttempts);
    }

    protected function currentPasswordIsValid(Model $user, string $password): bool
    {
        return app(Timebox::class)->call(function ($timebox) use ($user, $password) {
            // Through the provider, like signing in: it may check the password its own way.
            try {
                $valid = Guardian::authProvider()->validateCredentials($user, ['password' => $password]);
            } catch (UnsupportedAuthGuardException) {
                $valid = Hash::check($password, (string) $user->getAuthPassword());
            }

            // Only a correct password returns early, so timing does not reveal a wrong one.
            if ($valid) {
                $timebox->returnEarly();
            }

            return $valid;
        }, config('auth.timebox_duration', 200000));
    }

    /**
     * Right after confirming another way than the password, and for one change: whoever has the session
     * later must still know the password.
     */
    public static function currentPasswordIsOptional(): bool
    {
        $via = Guardian::passwordConfirmedVia();

        return $via !== null && $via !== 'password' && Guardian::passwordWasRecentlyConfirmed(static::OTHER_CONFIRMATION_SECONDS);
    }

    public static function rules(): array
    {
        return [
            // Not the rules of a new password: a stricter policy must not lock users out.
            'current_password' => [static::currentPasswordIsOptional() ? 'nullable' : 'required', 'string'],
            ...NewPasswordRules::get(),
        ];
    }
}
