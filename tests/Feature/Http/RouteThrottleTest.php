<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Http\Middleware\SetUpFortress;
use Datalogix\Guardian\Http\Middleware\ThrottleRequests;
use Illuminate\Cache\RateLimiter as CacheRateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()->emailVerification(),
        Fortress::make()->admin()->emailVerification(),
    ]);
});

test('each page of each fortress counts its own requests', function () {
    $prefixes = collect(Route::getRoutes()->getRoutes())
        ->map(fn ($route) => $route->gatherMiddleware())
        ->filter(fn (array $middleware) => collect($middleware)->contains(fn ($name): bool => is_string($name) && Str::startsWith($name, SetUpFortress::class)))
        ->flatten()
        ->filter(fn ($middleware): bool => is_string($middleware) && Str::startsWith($middleware, ['throttle:', ThrottleRequests::class.':']))
        ->map(fn (string $middleware): ?string => explode(',', $middleware)[2] ?? null)
        ->unique()
        ->values();

    expect($prefixes->all())
        ->not->toContain(null)
        ->toContain('guardian:default:verify-email:')
        ->toContain('guardian:admin:verify-email:');
});

test('a named limiter is found and counts on the configured cache store', function () {
    config([
        'cache.stores.guardian' => ['driver' => 'array'],
        'guardian.cache_store' => 'guardian',
    ]);

    RateLimiter::for('pages', fn () => Limit::perMinute(1)->by('visitor'));
    Route::middleware(['web', ThrottleRequests::using('pages')])->get('/pages', fn (): string => 'pages');

    // Laravel's key of a named limiter: its name and the key of its limit.
    $key = md5('pages'.'visitor');

    $this->get('/pages')->assertOk();

    expect((new CacheRateLimiter(Cache::store('guardian')))->attempts($key))->toBe(1)
        ->and(RateLimiter::attempts($key))->toBe(0);

    $this->get('/pages')->assertTooManyRequests();
});
