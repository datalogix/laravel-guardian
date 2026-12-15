<?php

namespace Datalogix\Guardian\Tests\Concerns;

use Closure;
use Datalogix\Guardian\Actions\Concerns\HasRateLimiter;

/**
 * Calls the protected methods of the HasRateLimiter concern.
 */
trait HasRateLimiterHarness
{
    protected function harness(): object
    {
        return new class
        {
            use HasRateLimiter;

            public function reserve(string $key, $max, Closure $onLockout, ?int $decaySeconds = null): mixed
            {
                return $this->reserveAttempt($key, $max, $onLockout, $decaySeconds);
            }

            public function action(Closure $callback, $max, bool $clearOnSuccess = false, ?int $decaySeconds = null): mixed
            {
                return $this->throttleAction($callback, fn (): string => 'locked out', 'key', $max, clearOnSuccess: $clearOnSuccess, decaySeconds: $decaySeconds);
            }

            public function clear(string $key, $max): void
            {
                $this->clearAttempts($key, $max);
            }

            public function key(object $user): string
            {
                return $this->userKey($user);
            }

            public function perIdentifier(Closure $callback, mixed $identifier, $max): mixed
            {
                return $this->throttlePerIdentifierAndIp($callback, fn (): string => 'locked out', $identifier, $max);
            }

            public function throttle(?string $key = null, bool $includeIp = true): string
            {
                return $this->throttleKey($key, $includeIp);
            }
        };
    }
}
