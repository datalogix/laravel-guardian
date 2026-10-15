<?php

namespace Datalogix\Guardian\Actions;

use Datalogix\Guardian\Actions\Contracts\HasValidationRules;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Exceptions\LoginException;
use Datalogix\Guardian\Exceptions\UnsupportedAuthGuardException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\AuthenticationFlowResult;
use Datalogix\Guardian\Support\PostAuthenticationFlow;
use Datalogix\Guardian\Support\UserAttributes;
use Illuminate\Auth\Events\Attempting;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Validated;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;

class Login implements HasValidationRules
{
    public const ACCOUNT_DECAY_SECONDS = 3600;

    use Concerns\HasRateLimiter;
    use Concerns\RemapsLoginField;

    public function __construct(
        protected PostAuthenticationFlow $postAuthenticationFlow,
    ) {}

    public function __invoke(array $data = [], bool $remember = false): AuthenticationFlowResult
    {
        $maxAttempts = Guardian::getLoginFeature()->getMaxAttempts();
        $login = (string) Guardian::getIdentifierKey()->normalize($data['login'] ?? '');
        $throttleKey = $this->throttleKey($login);

        $credentials = $this->remapLoginField(['login' => $data['login'] ?? '', 'password' => $data['password'] ?? '']);

        // Per IP whatever the login too: one password tried on many accounts.
        $this->reserveAttempt(
            $this->throttleKey(),
            $this->ipMaxAttempts($maxAttempts),
            fn (int $seconds) => throw LoginException::rateLimited($seconds),
        );

        $this->reserveAttempt(
            $throttleKey,
            $maxAttempts,
            function (int $seconds, bool $started) use ($credentials) {
                if ($started && ($user = $this->retrieveUser($credentials)) instanceof Model) {
                    Guardian::recordAccountEvent($user, AccountEvent::LockedOut);
                }

                throw LoginException::rateLimited($seconds);
            }
        );

        $maxPerAccount = Guardian::getLoginMaxAttemptsPerAccount();
        // Without the IP address: the failures on the login, wherever they come from. Made-up logins count too, alike.
        $accountKey = $this->accountThrottleKey(Guardian::getCurrentOrDefaultFortress(), $login);
        $accountHits = $this->reserveAccountAttempt($accountKey, $maxPerAccount);

        $guardName = Guardian::getGuard();

        event(new Attempting($guardName, $credentials, $remember));

        $user = $this->timeboxedAttempt($credentials, $guardName);

        if (! $user) {
            $this->recordAccountFailure($accountHits, $maxPerAccount, $credentials);

            throw LoginException::invalid();
        }

        // The password was right: not a failure on the account, even if the user cannot access.
        $this->clearRateLimiterIfThrottled($accountKey, $maxPerAccount);

        if ($user instanceof Model && Guardian::cannotAccess($user)) {
            throw LoginException::cannotAccess();
        }

        $this->clearRateLimiterIfThrottled($throttleKey, $maxAttempts);

        if ($user instanceof Model) {
            Guardian::getCurrentOrDefaultFortress()->passwordWasVerified($user, (string) ($data['password'] ?? ''));
        }

        return $this->postAuthenticationFlow->handle($user, $remember);
    }

    /**
     * Counted before the attempt, so concurrent ones cannot all slip under the limit; cleared once the password is right.
     */
    protected function reserveAccountAttempt(string $accountKey, int|false $maxPerAccount): int
    {
        if (! $this->shouldThrottle($maxPerAccount)) {
            return 0;
        }

        $hits = $this->rateLimiter()->hit($accountKey, static::ACCOUNT_DECAY_SECONDS);

        if ($hits > $maxPerAccount) {
            event(new Lockout(request()));

            throw LoginException::accountPaused($this->rateLimiter()->availableIn($accountKey));
        }

        return $hits;
    }

    /**
     * Once the password changes, its owner signs in again at once: in every fortress that pauses accounts.
     */
    public function clearAccountFailures(Model $user): void
    {
        foreach (app(FortressRegistry::class)->all() as $fortress) {
            if ($fortress->getLoginMaxAttemptsPerAccount() === false || ! $this->isUserOf($fortress, $user)) {
                continue;
            }

            $login = UserAttributes::get($user, $fortress->getIdentifierKey()->value);

            if (filled($login)) {
                $this->rateLimiter()->clear($this->accountThrottleKey($fortress, (string) $login));
            }
        }
    }

    /**
     * A user of another model with the same login, an admin with the e-mail of a customer, keeps its own pause.
     */
    protected function isUserOf(Fortress $fortress, Model $user): bool
    {
        try {
            return is_a($user, $fortress->authModelClass()) && $fortress->canAccess($user);
        } catch (UnsupportedAuthGuardException) {
            return false;
        }
    }

    /**
     * Per model and guard, not per fortress: fortresses signing in the same users share the pause,
     * or each one would give as many attempts again.
     */
    protected function accountThrottleKey(Fortress $fortress, string $login): string
    {
        try {
            $users = $fortress->authModelClass();
        } catch (UnsupportedAuthGuardException) {
            $users = $fortress->getId();
        }

        return sha1(implode('|', [static::class, $users, $fortress->getGuard(), Str::lower((string) $fortress->getIdentifierKey()->normalize($login))]));
    }

    /**
     * The failure that reaches the limit pauses the account, and tells its user once.
     */
    protected function recordAccountFailure(int $accountHits, int|false $maxPerAccount, array $credentials): void
    {
        if (! $this->shouldThrottle($maxPerAccount) || $accountHits !== $maxPerAccount) {
            return;
        }

        $user = $this->retrieveUser($credentials);

        event(new Lockout(request()));

        if ($user instanceof Model) {
            $fortress = Guardian::getCurrentOrDefaultFortress();

            // After the response, like a made-up login, which has nothing to keep: the time would tell them apart.
            defer(function () use ($fortress, $user, $maxPerAccount) {
                $fortress->recordAccountEvent($user, AccountEvent::LockedOut, ['account' => true]);
                $fortress->recordAccountEvent($user, AccountEvent::LoginFailures, ['count' => $maxPerAccount]);
            }, always: true);
        }
    }

    protected function timeboxedAttempt(array $credentials, string $guardName): ?Authenticatable
    {
        return app(Timebox::class)->call(function ($timebox) use ($credentials, $guardName) {
            $user = $this->retrieveUser($credentials);

            if (! $user || ! $this->credentialsAreValid($user, $credentials)) {
                event(new Failed($guardName, $user, $credentials));

                // Only for accounts that exist: anyone could otherwise fill the table with made-up logins.
                if ($user instanceof Model) {
                    Guardian::recordAccountEvent($user, AccountEvent::LoginFailed);
                }

                return null;
            }

            $this->rehashPasswordIfRequired($user, $credentials);

            event(new Validated($guardName, $user));

            $timebox->returnEarly();

            return $user;
        }, config('auth.timebox_duration', 200000));
    }

    public static function rules(): array
    {
        return [
            'login' => Guardian::getIdentifierKey()->rules(),
            'password' => ['required', 'string'],
        ];
    }

    protected function retrieveUser(array $credentials): ?Authenticatable
    {
        try {
            return Guardian::authProvider()->retrieveByCredentials($credentials);
        } catch (UnsupportedAuthGuardException) {
            return null;
        }
    }

    protected function credentialsAreValid(Authenticatable $user, array $credentials): bool
    {
        return Guardian::authProvider()->validateCredentials($user, $credentials);
    }

    protected function rehashPasswordIfRequired(Authenticatable $user, array $credentials): void
    {
        Guardian::authProvider()->rehashPasswordIfRequired($user, $credentials);
    }
}
