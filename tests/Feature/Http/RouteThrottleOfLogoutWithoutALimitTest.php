<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Http\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->logout(maxAttempts: 5)->logout(maxAttempts: 0)]);
});

test('a route without a limit has no throttle', function () {
    $middleware = Route::getRoutes()->getByName('auth.logout')->gatherMiddleware();

    expect(array_filter($middleware, fn ($name): bool => is_string($name) && Str::startsWith($name, ['throttle:', ThrottleRequests::class.':'])))->toBeEmpty();
});
