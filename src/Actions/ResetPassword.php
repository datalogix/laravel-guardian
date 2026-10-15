<?php

namespace Datalogix\Guardian\Actions;

use Datalogix\Guardian\Actions\Concerns\HasRateLimiter;
use Datalogix\Guardian\Actions\Concerns\RemapsLoginField;
use Datalogix\Guardian\Actions\Concerns\SavesNewPassword;
use Datalogix\Guardian\Actions\Contracts\HasValidationRules;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\PasswordChanged;
use Datalogix\Guardian\Exceptions\ResetPasswordException;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\NewPasswordRules;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Password;

class ResetPassword implements HasValidationRules
{
    use HasRateLimiter;
    use RemapsLoginField;
    use SavesNewPassword;

    public function __invoke(array $data = []): string
    {
        $credentials = $this->remapLoginField($data);
        $maxAttempts = Guardian::getResetPasswordFeature()->getMaxAttempts();
        $onLockout = fn (int $seconds) => throw ResetPasswordException::rateLimited($seconds);

        // Per IP on each login, and per IP whatever the login: cycling logins does not get around it.
        return $this->throttleAction(
            fn () => $this->throttleAction(
                function () use ($credentials) {
                    $status = $this->reset($credentials);

                    if ($status !== Password::PASSWORD_RESET) {
                        throw ResetPasswordException::forStatus($this->publicStatus($status));
                    }

                    return $status;
                },
                $onLockout,
                (string) Guardian::getIdentifierKey()->normalize($data['login'] ?? ''),
                $maxAttempts,
            ),
            $onLockout,
            maxAttempts: $this->ipMaxAttempts($maxAttempts),
        );
    }

    /**
     * Unless the fortress reveals accounts, an unknown login gets the answer of a wrong token: telling them
     * apart would say which logins have an account.
     */
    protected function publicStatus(string $status): string
    {
        return $status === Password::INVALID_USER && ! Guardian::shouldRevealAccountsOnPasswordReset()
            ? Password::INVALID_TOKEN
            : $status;
    }

    protected function reset(array $credentials): string
    {
        $deniedAccess = false;

        $status = Password::broker(Guardian::getPasswordBroker())->reset(
            $credentials,
            function (CanResetPassword|Model|Authenticatable $user, string $password) use (&$deniedAccess) {
                if (! $user instanceof Model || Guardian::cannotAccess($user)) {
                    $deniedAccess = true;

                    return;
                }

                // Thrown before saving, a refused password leaves the token working.
                Guardian::wrapInDatabaseTransaction(fn () => $this->storePassword($user, $password, reason: 'reset'));

                // A reset is how an account is taken back: whatever kept access to it ends.
                $fortress = $this->endOtherAccess($user);

                event(new PasswordReset($user));
                event(new PasswordChanged($fortress, $user));

                $fortress->recordAccountEvent($user, AccountEvent::PasswordReset);
            }
        );

        // Same answer as for an unknown user.
        return $deniedAccess ? Password::INVALID_USER : $status;
    }

    public static function rules(): array
    {
        return [
            'token' => ['required'],
            'login' => Guardian::getIdentifierKey()->rules(),
            ...NewPasswordRules::get(),
        ];
    }
}
