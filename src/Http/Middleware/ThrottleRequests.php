<?php

namespace Datalogix\Guardian\Http\Middleware;

use Closure;
use Datalogix\Guardian\Support\Security\UsesRateLimiter;
use Illuminate\Routing\Middleware\ThrottleRequests as BaseThrottleRequests;
use Illuminate\Support\Facades\RateLimiter;

class ThrottleRequests extends BaseThrottleRequests
{
    use UsesRateLimiter;

    /**
     * On `guardian.cache_store` like the limits of the actions: Laravel's counts on `cache.limiter`, which may be a
     * store each server keeps apart.
     */
    public function __construct()
    {
        parent::__construct($this->rateLimiter());
    }

    public function handle($request, Closure $next, $maxAttempts = 60, $decayMinutes = 1, $prefix = '')
    {
        // The named limiters are defined on Laravel's limiter, which the one of `guardian.cache_store` doesn't know:
        // they are read there, and their hits still count on the store of Guardian.
        if (is_string($maxAttempts) && func_num_args() === 3 && ($limiter = RateLimiter::limiter($maxAttempts)) !== null) {
            return $this->handleRequestUsingNamedLimiter($request, $next, $maxAttempts, $limiter);
        }

        return parent::handle(...func_get_args());
    }
}
