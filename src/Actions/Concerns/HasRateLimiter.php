<?php

namespace Datalogix\Guardian\Actions\Concerns;

use Closure;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Database\UserAttributes;
use Datalogix\Guardian\Support\Security\UsesRateLimiter;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

trait HasRateLimiter
{
    use UsesRateLimiter;

    public const IP_ATTEMPTS_MULTIPLIER = 10;

    /**
     * The limit per IP whatever the identifier: higher than per identifier, as many people can share an address.
     */
    protected function ipMaxAttempts(int|false|null $maxAttempts): int|false|null
    {
        return is_int($maxAttempts) ? $maxAttempts * self::IP_ATTEMPTS_MULTIPLIER : $maxAttempts;
    }

    /**
     * Counted before the attempt, atomically, so concurrent attempts cannot all slip under the limit.
     * `$onLockout` is also told whether this attempt is the one that started the lockout.
     * Null under the limit; past it, what `$onLockout` returns, if it doesn't throw.
     *
     * @param  Closure(int, bool): mixed  $onLockout
     */
    protected function reserveAttempt(string $throttleKey, int|false|null $maxAttempts, Closure $onLockout, ?int $decaySeconds = null): mixed
    {
        if (! $this->shouldThrottle($maxAttempts)) {
            return null;
        }

        $hits = $this->rateLimiter()->hit($throttleKey, $decaySeconds ?? 60);

        if ($hits <= $maxAttempts) {
            return null;
        }

        event(new Lockout(request()));

        return $onLockout($this->rateLimiter()->availableIn($throttleKey), $hits === $maxAttempts + 1);
    }

    protected function clearAttempts(string $throttleKey, int|false|null $maxAttempts): void
    {
        if ($this->shouldThrottle($maxAttempts)) {
            $this->rateLimiter()->clear($throttleKey);
        }
    }

    /**
     * The key of a limit per user: `throttleKey()` adds the fortress and its guard, and the IP address unless given
     * `includeIp: false`.
     */
    protected function userKey(Authenticatable|Model $user): string
    {
        return UserAttributes::keyOf($user);
    }

    /**
     * The result of `$callback`, `true` when it returns nothing, whether or not the action is throttled; when locked
     * out, what `$onLockout` returns, if it doesn't throw.
     *
     * @param  Closure(int): mixed  $onLockout
     */
    protected function throttleAction(
        Closure $callback,
        Closure $onLockout,
        ?string $key = null,
        int|false|null $maxAttempts = null,
        bool $includeIp = true,
        bool $clearOnSuccess = false,
        ?int $decaySeconds = null,
    ): mixed {
        if (! $this->shouldThrottle($maxAttempts)) {
            return $callback() ?? true;
        }

        $throttleKey = $this->throttleKey($key, $includeIp);
        $lockedOut = false;

        $lockout = $this->reserveAttempt($throttleKey, $maxAttempts, function (int $seconds) use ($onLockout, &$lockedOut) {
            $lockedOut = true;

            return $onLockout($seconds);
        }, $decaySeconds);

        if ($lockedOut) {
            return $lockout;
        }

        $result = $callback();

        if ($clearOnSuccess) {
            $this->rateLimiter()->clear($throttleKey);
        }

        return $result ?? true;
    }

    /**
     * Per IP on each identifier, and per IP whatever the identifier: cycling identifiers does not get around it.
     */
    protected function throttlePerIdentifierAndIp(Closure $callback, Closure $onLockout, mixed $identifier, int|false|null $maxAttempts): mixed
    {
        return $this->throttleAction(
            fn () => $this->throttleAction(
                $callback,
                $onLockout,
                (string) $this->throttledFortress()->getIdentifierType()->normalize($identifier ?? ''),
                $maxAttempts,
            ),
            $onLockout,
            maxAttempts: $this->ipMaxAttempts($maxAttempts),
        );
    }

    protected function throttleKey(?string $key = null, bool $includeIp = true): string
    {
        $fortress = $this->throttledFortress();

        // Empty parts are dropped. The key is marked, so an empty one never shares the counter of the IP address.
        return sha1(implode('|', array_filter([
            static::class,
            $fortress->getId(),
            $fortress->getGuard(),
            $includeIp ? request()->ip() : null,
            $key === null ? null : 'key:'.$this->foldIdentifier($key),
        ], fn (?string $part): bool => $part !== null && $part !== '')));
    }

    protected function throttledFortress(): Fortress
    {
        return Guardian::getCurrentOrDefaultFortress();
    }
}
