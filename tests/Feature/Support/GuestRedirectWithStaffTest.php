<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Middleware\Authenticate;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.guards.staff', ['driver' => 'session', 'provider' => 'users']);
    $app['config']->set('auth.guards.api', ['driver' => 'session', 'provider' => 'users']);

    $this->withFortresses(fn (): array => [Fortress::make()->basic(), Fortress::make()->admin()->guard('staff')]);
});

beforeEach(function () {
    // As in a request: Laravel sets its default destination when the HTTP kernel is made.
    $this->app->make(HttpKernel::class);
});

// `auth:api` keeps the guest out before Guardian's `Authenticate`, whose redirect is its own: the guest goes where
// another middleware of the route logs them in.
test('a guest of a route with the authenticate middleware of a fortress goes to that fortress', function () {
    Route::middleware(['web', 'auth:api', Authenticate::class.':admin'])->get('/reports', fn (): string => 'reports');

    $this->get('/reports')->assertRedirect(Guardian::getFortress('admin')->getLoginUrl());
});

test('a guest of a route with the authenticate middleware without a fortress goes to the default one', function () {
    Route::middleware(['web', 'auth:api', Authenticate::class])->get('/reports', fn (): string => 'reports');

    $this->get('/reports')->assertRedirect(Guardian::getDefaultFortress()->getLoginUrl());
});
