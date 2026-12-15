<?php

namespace Datalogix\Guardian\Actions;

use Datalogix\Guardian\Actions\Concerns\HasRateLimiter;
use Datalogix\Guardian\Actions\Concerns\RemapsIdentifierField;
use Datalogix\Guardian\Actions\Concerns\UsesTimebox;
use Datalogix\Guardian\Exceptions\PasswordResetException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Security\DummyHash;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Support\Facades\Password;

class ForgotPassword
{
    use HasRateLimiter;
    use RemapsIdentifierField;
    use UsesTimebox;

    public const GENERIC_STATUS = 'If an account exists with those details, we have emailed a password reset link.';

    /**
     * The status of the password broker when the fortress reveals accounts, or else `GENERIC_STATUS`.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws PasswordResetException When a limit is reached.
     */
    public function __invoke(array $data = []): string
    {
        $fortress = Guardian::getCurrentOrDefaultFortress();
        $credentials = $this->remapIdentifierField($data, $fortress);
        $maxAttempts = $fortress->getForgotPasswordFeature()->getMaxAttempts();
        $onLockout = fn (int $seconds): never => throw PasswordResetException::rateLimited($seconds);

        return $this->throttlePerIdentifierAndIp(fn (): string => $this->timeboxedSendResetLink($fortress, $credentials), $onLockout, $data['identifier'] ?? null, $maxAttempts);
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    protected function timeboxedSendResetLink(Fortress $fortress, array $credentials): string
    {
        /** @var \Illuminate\Auth\Passwords\PasswordBroker $broker */
        $broker = Password::broker($fortress->getPasswordBroker());

        // Outside the timebox, as the broker looks the user up anyway: it runs whether or not the account exists.
        $user = $broker->getUser($credentials);

        if ($fortress->shouldRevealAccountsOnPasswordReset()) {
            return $this->sendResetLink($fortress, $broker, $user, $credentials);
        }

        // Same duration whether or not the account exists.
        return $this->timeboxed(function () use ($fortress, $broker, $user, $credentials): string {
            $this->sendResetLink($fortress, $broker, $user, $credentials);

            return self::GENERIC_STATUS;
        });
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    protected function sendResetLink(Fortress $fortress, PasswordBroker $broker, ?CanResetPassword $user, array $credentials): string
    {
        // Like an unknown identifier, without the broker: it would keep a token and answer that the link was sent.
        if (! $user instanceof Authenticatable || $fortress->cannotAccess($user)) {
            // In place of the broker hashing the token of an account that exists, so both take as long.
            DummyHash::run();

            return Password::INVALID_USER;
        }

        return $broker->sendResetLink(
            $credentials,
            function (CanResetPassword|Authenticatable $user, string $token): void {
                // After the response: sending takes time only for accounts that exist, which would tell them apart.
                defer(function () use ($user, $token): void {
                    $user->sendPasswordResetNotification($token);

                    event(new PasswordResetLinkSent($user));
                }, always: true);
            },
        );
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'identifier' => Guardian::getIdentifierType()->rules(),
        ];
    }
}
