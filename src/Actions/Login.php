<?php

namespace Datalogix\Guardian\Actions;

use Datalogix\Guardian\Actions\Concerns\HasRateLimiter;
use Datalogix\Guardian\Actions\Concerns\RemapsIdentifierField;
use Datalogix\Guardian\Actions\Concerns\UsesTimebox;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Exceptions\LoginException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Flow\LoginAttempt;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlowResult;
use Datalogix\Guardian\Support\Security\AccountLoginLimiter;
use Datalogix\Guardian\Support\Security\DummyHash;
use Illuminate\Auth\Events\Attempting;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Validated;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

class Login
{
    use HasRateLimiter;
    use RemapsIdentifierField;
    use UsesTimebox;

    public function __construct(
        protected PostAuthenticationFlow $postAuthenticationFlow,
        protected AccountLoginLimiter $accountLoginLimiter,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws LoginException When the password is wrong, the user is kept out, or a limit is reached.
     */
    public function __invoke(array $data = [], bool $remember = false): PostAuthenticationFlowResult
    {
        $fortress = Guardian::getCurrentOrDefaultFortress();
        $maxAttempts = $fortress->getLoginFeature()->getMaxAttempts();
        $credentials = $this->remapIdentifierField(['identifier' => $data['identifier'] ?? '', 'password' => $data['password'] ?? ''], $fortress);
        $identifier = (string) $credentials[$fortress->getIdentifierType()->value];

        $this->reserveIpAttempt($maxAttempts);
        $identifierThrottleKey = $this->reserveIdentifierAttempt($fortress, $credentials, $identifier, $maxAttempts);

        // Outside the timebox, like the brokers' lookup: it runs for both answers, and the limiter of the account
        // needs it first.
        $foundUser = $this->retrieveUser($fortress, $credentials);
        // Without the IP address: the failures on the account, from wherever they come. Made-up identifiers too.
        $accountKeys = $this->accountLoginLimiter->keys($fortress, $identifier, $foundUser);
        $accountHits = $this->accountLoginLimiter->reserve($fortress, $accountKeys);

        event(new Attempting($fortress->getGuard(), $credentials, $remember));

        [$user, $canAccess] = $this->timeboxedAttempt($fortress, $foundUser, $credentials);

        if (! $user) {
            $this->accountLoginLimiter->recordFailure($fortress, $accountHits, $foundUser);

            throw LoginException::invalid();
        }

        // Also for a user kept out: their password was right, and the message already says so.
        $this->accountLoginLimiter->clearFailures($fortress, $accountKeys);
        $this->clearAttempts($identifierThrottleKey, $maxAttempts);
        $this->giveBackIpAttempt($maxAttempts);

        if (! $canAccess) {
            throw LoginException::cannotAccess();
        }

        if ($user instanceof Model) {
            foreach ($fortress->getLoginSettings()->passwordVerified as $callback) {
                $callback($user, (string) ($data['password'] ?? ''), $fortress);
            }
        }

        return $this->postAuthenticationFlow->handle(new LoginAttempt($user, $remember), fortress: $fortress);
    }

    /**
     * Per IP whatever the identifier: one password tried on many accounts.
     *
     * @throws LoginException When the limit is reached.
     */
    protected function reserveIpAttempt(int|false|null $maxAttempts): void
    {
        $this->reserveAttempt(
            $this->throttleKey(),
            $this->ipMaxAttempts($maxAttempts),
            fn (int $seconds): never => throw LoginException::rateLimited($seconds),
        );
    }

    /**
     * Per IP on the identifier. The attempt that starts the lockout records `LockedOut` on the account, if there is
     * one. Gives back the throttle key, to clear it once the password is right.
     *
     * @param  array<string, mixed>  $credentials
     *
     * @throws LoginException When the limit is reached.
     */
    protected function reserveIdentifierAttempt(Fortress $fortress, array $credentials, string $identifier, int|false|null $maxAttempts): string
    {
        $throttleKey = $this->throttleKey($identifier);

        $this->reserveAttempt(
            $throttleKey,
            $maxAttempts,
            function (int $seconds, bool $started) use ($credentials, $fortress): never {
                // After the response, the lookup too: its time would tell apart a made-up identifier, with nothing to
                // record.
                if ($started) {
                    defer(function () use ($credentials, $fortress): void {
                        if (($user = $this->retrieveUser($fortress, $credentials)) instanceof Model) {
                            $fortress->recordAccountEvent($user, AccountEvent::LockedOut);
                        }
                    }, always: true);
                }

                throw LoginException::rateLimited($seconds);
            }
        );

        return $throttleKey;
    }

    /**
     * Only this attempt is given back, not cleared: logging in to an account of their own would otherwise let anyone
     * start over on the limit of the IP address. A window that ended meanwhile has nothing to give back: the counter
     * would go below zero and allow one more attempt.
     */
    protected function giveBackIpAttempt(int|false|null $maxAttempts): void
    {
        $throttleKey = $this->throttleKey();

        // Read and given back in two steps: a window ending in between leaves it below zero, cleared then.
        if ($this->shouldThrottle($this->ipMaxAttempts($maxAttempts)) && $this->rateLimiter()->attempts($throttleKey) > 0
            && $this->rateLimiter()->decrement($throttleKey) < 0) {
            $this->rateLimiter()->clear($throttleKey);
        }
    }

    /**
     * @param  array<string, mixed>  $credentials
     * @return array{0: ?Authenticatable, 1: bool} The user whose password is right, and whether they may access.
     */
    protected function timeboxedAttempt(Fortress $fortress, ?Authenticatable $user, array $credentials): array
    {
        $guardName = $fortress->getGuard();

        return $this->timeboxed(function ($timebox) use ($fortress, $user, $credentials, $guardName): array {
            if (! $user instanceof Authenticatable) {
                DummyHash::run();
            }

            if (! $user instanceof Authenticatable || ! $this->credentialsAreValid($fortress, $user, $credentials)) {
                event(new Failed($guardName, $user, $credentials));

                // Only for accounts that exist: anyone could otherwise fill the table with made-up identifiers.
                // After the response, as its listeners take time only for them.
                if ($user instanceof Model) {
                    defer(fn () => $fortress->recordAccountEvent($user, AccountEvent::LoginFailed), always: true);
                }

                return [null, false];
            }

            $this->rehashPasswordIfRequired($fortress, $user, $credentials);

            event(new Validated($guardName, $user));

            // A user kept out is answered as late as a wrong password: the time must not tell their password is right.
            $canAccess = $fortress->canAccess($user);

            if ($canAccess) {
                $timebox->returnEarly();
            }

            return [$user, $canAccess];
        });
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'identifier' => Guardian::getIdentifierType()->rules(),
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    protected function retrieveUser(Fortress $fortress, array $credentials): ?Authenticatable
    {
        return $fortress->findUserProvider()?->retrieveByCredentials($credentials);
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    protected function credentialsAreValid(Fortress $fortress, Authenticatable $user, array $credentials): bool
    {
        return $fortress->getUserProvider()->validateCredentials($user, $credentials);
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    protected function rehashPasswordIfRequired(Fortress $fortress, Authenticatable $user, array $credentials): void
    {
        $fortress->getUserProvider()->rehashPasswordIfRequired($user, $credentials);
    }
}
