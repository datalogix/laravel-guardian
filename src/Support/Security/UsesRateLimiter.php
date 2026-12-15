<?php

namespace Datalogix\Guardian\Support\Security;

use Illuminate\Cache\RateLimiter as CacheRateLimiter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * The rate limiter on `guardian.cache_store`, with no tie to the request or its fortress. A plugin uses it through
 * `Actions\Concerns\HasRateLimiter`.
 */
trait UsesRateLimiter
{
    /**
     * @var array<string, CacheRateLimiter>
     */
    protected array $cacheRateLimiters = [];

    protected function rateLimiter(): CacheRateLimiter
    {
        $store = config('guardian.cache_store');

        // One per store for the life of the instance: an attempt goes through several limits.
        return $store === null ? RateLimiter::getFacadeRoot() : $this->cacheRateLimiters[$store] ??= new CacheRateLimiter(Cache::store($store));
    }

    /**
     * `false`, `null` and 0 mean no limit, not one refusing every attempt.
     */
    protected function shouldThrottle(int|false|null $maxAttempts): bool
    {
        return is_int($maxAttempts) && $maxAttempts > 0;
    }

    /**
     * Without case and accents, as a database ignoring them finds "John" or "jöhn" for "john": an identifier kept as
     * typed would get one counter per spelling.
     */
    protected function foldIdentifier(string $identifier): string
    {
        // A letter with no ASCII form is kept, or every identifier written in it would share one counter.
        return Str::lower((string) preg_replace_callback('/\X/u', fn (array $match) => Str::ascii($match[0]) ?: $match[0], $identifier));
    }
}
