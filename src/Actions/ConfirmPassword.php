<?php

namespace Datalogix\Guardian\Actions;

use Datalogix\Guardian\Actions\Contracts\HasValidationRules;
use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Datalogix\Guardian\Exceptions\UnsupportedAuthGuardException;
use Datalogix\Guardian\Guardian;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Timebox;

class ConfirmPassword implements HasValidationRules
{
    use Concerns\HasRateLimiter;

    public function __invoke(array $data = []): void
    {
        $auth = Guardian::auth();
        $user = $auth->user();

        if (! $user) {
            throw PasswordConfirmationException::invalid();
        }

        $maxAttempts = Guardian::getPasswordConfirmationFeature()->getMaxAttempts();
        $throttleKey = $this->throttleKey($auth->id(), includeIp: false);

        $this->reserveAttempt(
            $throttleKey,
            $maxAttempts,
            fn (int $seconds) => throw PasswordConfirmationException::rateLimited($seconds)
        );

        if (! $this->timeboxedValidate($auth, $user, $data)) {
            throw PasswordConfirmationException::invalid();
        }

        $this->clearRateLimiterIfThrottled($throttleKey, $maxAttempts);

        Guardian::markPasswordConfirmed();
    }

    protected function timeboxedValidate($auth, Authenticatable $user, array $data): bool
    {
        return app(Timebox::class)->call(function ($timebox) use ($auth, $user, $data) {
            $valid = $this->validate($auth, $user, $data);

            // Only a correct password returns early, so timing does not reveal a wrong one.
            if ($valid) {
                $timebox->returnEarly();
            }

            return $valid;
        }, config('auth.timebox_duration', 200000));
    }

    /**
     * The password of the signed-in user itself: looked up again by its identifier, it could be another record's.
     */
    protected function validate($auth, Authenticatable $user, array $data): bool
    {
        try {
            return Guardian::authProvider()->validateCredentials($user, ['password' => (string) ($data['password'] ?? '')]);
        } catch (UnsupportedAuthGuardException) {
            $identifierKey = Guardian::getIdentifierKey();

            return $auth->validate([...$data, $identifierKey->value => data_get($user, $identifierKey->value)]);
        }
    }

    public static function rules(): array
    {
        return [
            // Not the rules of a new password: a stricter policy must not lock users out.
            'password' => ['required', 'string'],
        ];
    }
}
