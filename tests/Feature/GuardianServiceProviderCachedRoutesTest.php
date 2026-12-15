<?php

/**
 * A web request once `route:cache` ran: the configuration was checked then, in the terminal.
 */

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Routing\FortressRouteRegistrar;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;
use function Orchestra\Testbench\Pest\setUp;

// Before the application is created.
setUp(function ($parent) {
    $_ENV['APP_ROUTES_CACHE'] = $_SERVER['APP_ROUTES_CACHE'] = dirname(__DIR__).'/Fixtures/stubs/cached-routes.php';

    $parent();
});

afterEach(function () {
    unset($_ENV['APP_ROUTES_CACHE'], $_SERVER['APP_ROUTES_CACHE']);
});

defineEnvironment(function ($app) {
    (fn (): bool => $this->isRunningInConsole = false)->call($app);

    // Two defaults would fail the validation.
    $this->withFortresses(fn (): array => [Fortress::make()->basic(), Fortress::make()->admin()->default()]);
});

test('the fortresses are not validated again', function () {
    expect($this->app->routesAreCached())->toBeTrue();
    expect(Guardian::getFortresses())->toHaveCount(2);
});

test('a fortress adds no route to compiled ones', function () {
    Route::setCompiledRoutes(Route::getRoutes()->compile());
    $count = count(Route::getRoutes()->getRoutes());

    expect((new FortressRouteRegistrar(Fortress::make()->basic('other')))->register())->toBe([]);
    expect(Route::getRoutes()->getRoutes())->toHaveCount($count);
});
