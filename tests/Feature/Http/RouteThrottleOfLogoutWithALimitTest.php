<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Cache\RateLimiter as CacheRateLimiter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->logout(maxAttempts: 1)]);
});

test('a throttled route counts on the configured cache store', function () {
    config([
        'cache.stores.guardian' => ['driver' => 'array'],
        'guardian.cache_store' => 'guardian',
    ]);

    // Laravel's key: the prefix, then the domain and IP of a guest.
    $key = 'guardian:default:logout:'.sha1('|127.0.0.1');

    $this->post('/logout')->assertRedirect(Guardian::getLoginUrl());

    expect((new CacheRateLimiter(Cache::store('guardian')))->attempts($key))->toBe(1)
        ->and(RateLimiter::attempts($key))->toBe(0);

    $this->post('/logout')->assertTooManyRequests();
});
