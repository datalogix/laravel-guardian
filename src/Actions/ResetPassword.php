<?php

namespace Datalogix\Guardian\Actions;

use Datalogix\Guardian\Actions\Concerns\HasRateLimiter;
use Datalogix\Guardian\Actions\Concerns\RemapsIdentifierField;
use Datalogix\Guardian\Actions\Concerns\SavesNewPassword;
use Datalogix\Guardian\Actions\Concerns\UsesTimebox;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Exceptions\PasswordResetException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Security\DummyHash;
use Datalogix\Guardian\Support\Security\NewPasswordRules;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class ResetPassword
{
    use HasRateLimiter;
    use RemapsIdentifierField;
    use SavesNewPassword;
    use UsesTimebox;

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws PasswordResetException When the link or the identifier is refused, or a limit is reached.
     * @throws ValidationException When a rule of another fortress of the user refuses the password.
     */
    public function __invoke(array $data = []): string
    {
        $fortress = Guardian::getCurrentOrDefaultFortress();
        $credentials = $this->remapIdentifierField($data, $fortress);
        $maxAttempts = $fortress->getResetPasswordFeature()->getMaxAttempts();
        $onLockout = fn (int $seconds): never => throw PasswordResetException::rateLimited($seconds);

        return $this->throttlePerIdentifierAndIp(function () use ($fortress, $credentials): string {
            $status = $this->timeboxedReset($fortress, $credentials);

            if ($status !== Password::PASSWORD_RESET) {
                throw PasswordResetException::forStatus($this->publicStatus($fortress, $status));
            }

            return $status;
        }, $onLockout, $data['identifier'] ?? null, $maxAttempts);
    }

    /**
     * Unless the fortress reveals accounts, an unknown identifier gets the answer of a wrong token: telling
     * them apart would say which identifiers have an account.
     */
    protected function publicStatus(Fortress $fortress, string $status): string
    {
        return $status === Password::INVALID_USER && ! $fortress->shouldRevealAccountsOnPasswordReset()
            ? Password::INVALID_TOKEN
            : $status;
    }

    /**
     * Same duration whether or not the account exists, unless the fortress tells it: only a reset done returns early.
     *
     * @param  array<string, mixed>  $credentials
     */
    protected function timeboxedReset(Fortress $fortress, array $credentials): string
    {
        /** @var \Illuminate\Auth\Passwords\PasswordBroker $broker */
        $broker = Password::broker($fortress->getPasswordBroker());

        // Outside the timebox, as the broker looks the user up anyway: it runs whether or not the account exists.
        $user = $broker->getUser($credentials);

        if ($fortress->shouldRevealAccountsOnPasswordReset()) {
            return $this->reset($fortress, $broker, $user, $credentials);
        }

        return $this->timeboxed(function ($timebox) use ($fortress, $broker, $user, $credentials): string {
            $status = $this->reset($fortress, $broker, $user, $credentials);

            if ($status === Password::PASSWORD_RESET) {
                $timebox->returnEarly();
            }

            return $status;
        });
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    protected function reset(Fortress $fortress, PasswordBroker $broker, ?CanResetPassword $user, array $credentials): string
    {
        // Without the broker, in place of it checking the token of an account that exists, so both take as long. One
        // kept out too, and with the same answer: the broker would delete the token while saving nothing, the link then
        // refused once the user is let in again.
        if (! $user instanceof Model || ! $user instanceof Authenticatable || $fortress->cannotAccess($user)) {
            DummyHash::run();

            return Password::INVALID_USER;
        }

        return $broker->reset($credentials, function (Model&Authenticatable $user, string $password) use ($fortress): void {
            // A plugin refusing the password throws before the broker deletes the token, so the link still works.
            $fortresses = $this->validateNewPassword($user, $password, $fortress);

            $fortress->wrapInDatabaseTransaction(fn () => $this->storePassword($user, $password, reason: 'reset', fortresses: $fortresses));

            event(new PasswordReset($user));

            // A reset is how an account is taken back: whatever kept access to it ends.
            $this->completePasswordChange($user, AccountEvent::PasswordReset, $fortress);
        });
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'identifier' => Guardian::getIdentifierType()->rules(),
            ...NewPasswordRules::forForm(),
        ];
    }
}
