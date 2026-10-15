<?php

namespace Datalogix\Guardian\Actions;

use Datalogix\Guardian\Actions\Concerns\HasRateLimiter;
use Datalogix\Guardian\Actions\Concerns\RemapsLoginField;
use Datalogix\Guardian\Actions\Contracts\HasValidationRules;
use Datalogix\Guardian\Exceptions\ResetPasswordException;
use Datalogix\Guardian\Guardian;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Timebox;

class ForgotPassword implements HasValidationRules
{
    use HasRateLimiter;
    use RemapsLoginField;

    public const GENERIC_STATUS = 'If an account exists for that login, we have emailed a password reset link.';

    public function __invoke(array $data = [])
    {
        $credentials = $this->remapLoginField($data);
        $maxAttempts = Guardian::getForgotPasswordFeature()->getMaxAttempts();
        $onLockout = fn (int $seconds) => throw ResetPasswordException::rateLimited($seconds);

        // Limited per IP on each login, and per IP whatever the login: cycling logins does not get around it.
        return $this->throttleAction(
            fn () => $this->throttleAction(
                fn () => $this->sendResetLink($credentials),
                $onLockout,
                (string) Guardian::getIdentifierKey()->normalize($data['login'] ?? ''),
                $maxAttempts,
            ),
            $onLockout,
            maxAttempts: $this->ipMaxAttempts($maxAttempts),
        );
    }

    protected function sendResetLink(array $credentials): string
    {
        if (Guardian::shouldRevealAccountsOnPasswordReset()) {
            return $this->requestResetLink($credentials);
        }

        // Same duration whether or not the account exists.
        return app(Timebox::class)->call(function () use ($credentials) {
            $this->requestResetLink($credentials);

            return self::GENERIC_STATUS;
        }, config('auth.timebox_duration', 200000));
    }

    protected function requestResetLink(array $credentials): string
    {
        $broker = Password::broker(Guardian::getPasswordBroker());
        $user = $broker->getUser($credentials);

        // Like an unknown login, before the broker: it would keep a token and answer that the link was sent.
        if (! $user instanceof Authenticatable || Guardian::cannotAccess($user)) {
            return Password::INVALID_USER;
        }

        return $broker->sendResetLink(
            $credentials,
            function (CanResetPassword|Authenticatable $user, string $token) {
                // After the response: sending takes time only for accounts that exist, which would tell them apart.
                defer(function () use ($user, $token) {
                    $user->sendPasswordResetNotification($token);

                    event(new PasswordResetLinkSent($user));
                }, always: true);
            },
        );
    }

    public static function rules(): array
    {
        return [
            'login' => Guardian::getIdentifierKey()->rules(),
        ];
    }
}
