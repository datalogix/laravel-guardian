<?php

namespace Datalogix\Guardian\Support\Security;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Exceptions\LoginException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Support\Database\UserAttributes;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * The failed logins on each account, from every IP address: past `maxAttemptsPerAccount` within
 * `accountDecaySeconds`, logging in to it with its password pauses.
 */
class AccountLoginLimiter
{
    use UsesRateLimiter;

    /**
     * Per model and guard, not per fortress: fortresses logging in the same users share the pause, or each one would
     * give as many attempts again. Those sharing it must have the same limit and window.
     */
    public function scope(Fortress $fortress): string
    {
        return implode('|', [$fortress->findUserModelClass() ?? $fortress->getId(), $fortress->getGuard()]);
    }

    /**
     * Every attempt counts against the identifier typed, found or not, so the answer is the same whether the account
     * exists, folded like the limits per IP address. The account found counts too, however its identifier was spelled:
     * a spelling folded another way still reaches its pause.
     *
     * @return list<string>
     */
    public function keys(Fortress $fortress, string $identifier, ?Authenticatable $user = null): array
    {
        $prefix = [static::class, $this->scope($fortress)];
        $folded = $this->foldIdentifier((string) $fortress->getIdentifierType()->normalize($identifier));

        // Two keys whether or not the account exists: one more hit for those that do would take longer.
        return [
            sha1(implode('|', [...$prefix, 'login:'.$folded])),
            sha1(implode('|', [...$prefix, $user instanceof Authenticatable ? 'user:'.$user->getAuthIdentifier() : 'none:'.$folded])),
        ];
    }

    /**
     * Counted before the attempt, so concurrent ones cannot all slip under the limit: the hits so far.
     *
     * @param  list<string>  $keys
     *
     * @throws LoginException When the account is paused.
     */
    public function reserve(Fortress $fortress, array $keys): int
    {
        $settings = $fortress->getLoginSettings();
        $maxAttempts = $settings->maxAttemptsPerAccount;

        if (! $this->shouldThrottle($maxAttempts)) {
            return 0;
        }

        $hits = [];

        foreach ($keys as $key) {
            $hits[$key] = $this->rateLimiter()->hit($key, $settings->accountDecaySeconds);
        }

        foreach ($hits as $key => $count) {
            if ($count > $maxAttempts) {
                event(new Lockout(request()));

                throw LoginException::accountPaused($this->rateLimiter()->availableIn($key), $fortress->getForgotPasswordUrl() !== null);
            }
        }

        return max($hits);
    }

    /**
     * The failure that reaches the limit pauses the account, and tells its user once.
     */
    public function recordFailure(Fortress $fortress, int $hits, ?Authenticatable $user): void
    {
        $settings = $fortress->getLoginSettings();
        $maxAttempts = $settings->maxAttemptsPerAccount;

        if (! $this->shouldThrottle($maxAttempts) || $hits !== $maxAttempts) {
            return;
        }

        event(new Lockout(request()));

        if ($user instanceof Model) {
            // After the response, like a made-up identifier, which has nothing to record: the time would tell them
            // apart.
            defer(function () use ($fortress, $user, $maxAttempts, $settings): void {
                $fortress->recordAccountEvent($user, AccountEvent::LockedOut, ['per_account' => true]);
                $fortress->recordAccountEvent($user, AccountEvent::LoginPaused, ['count' => $maxAttempts, 'decay_seconds' => $settings->accountDecaySeconds]);
            }, always: true);
        }
    }

    /**
     * The password was right: not a failure on the account, even if the user cannot access.
     *
     * @param  list<string>  $keys
     */
    public function clearFailures(Fortress $fortress, array $keys): void
    {
        if (! $this->shouldThrottle($fortress->getLoginSettings()->maxAttemptsPerAccount)) {
            return;
        }

        foreach ($keys as $key) {
            $this->rateLimiter()->clear($key);
        }
    }

    /**
     * Once the password changes, its owner logs in again at once: in every fortress that pauses accounts and lets the
     * user in.
     */
    public function clearAllFailures(Model&Authenticatable $user): void
    {
        foreach (app(FortressRegistry::class)->all() as $fortress) {
            if ($fortress->getLoginSettings()->maxAttemptsPerAccount === false || ! $fortress->hasUser($user)) {
                continue;
            }

            $identifier = UserAttributes::get($user, $fortress->getIdentifierType()->value);

            // With no identifier, the user never logged in with one: its keys would be those of every user without it.
            if (blank($identifier)) {
                continue;
            }

            foreach ($this->keys($fortress, (string) $identifier, $user) as $key) {
                $this->rateLimiter()->clear($key);
            }
        }
    }
}
