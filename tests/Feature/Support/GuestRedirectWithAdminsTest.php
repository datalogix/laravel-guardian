<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Testing\Fixtures\Admin;
use Datalogix\Guardian\Tests\Fixtures\AuthenticateSubclass;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => Admin::class]);
    $app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'admins']);
    $app['config']->set('auth.passwords.admins', ['provider' => 'admins', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 0]);

    $this->withFortresses(fn (): array => [Fortress::make()->basic(), Fortress::make()->admin()->guard('admin')->passwordReset(passwordBroker: 'admins')]);
});

beforeEach(function () {
    // As in a request: Laravel sets its default destination when the HTTP kernel is
    // made, before the application's and before Guardian wraps them.
    $this->app->make(HttpKernel::class);
});

test('a guest goes to the fortress of the guard of the route', function () {
    Route::middleware(['web', 'auth:admin'])->get('/reports', fn (): string => 'reports');

    $this->get('/reports')->assertRedirect(app(FortressRegistry::class)->get('admin')->getLoginUrl());
});

test('a guest of a route naming the middleware of laravel by its class goes to the fortress of its guard', function () {
    Route::middleware(['web', Authenticate::class.':admin'])->get('/reports', fn (): string => 'reports');

    $this->get('/reports')->assertRedirect(app(FortressRegistry::class)->get('admin')->getLoginUrl());
});

test('a guest of a route in a middleware group goes to the fortress of its guard', function () {
    app('router')->middlewareGroup('admin', ['auth:admin']);
    Route::middleware(['web', 'admin'])->get('/reports', fn (): string => 'reports');

    $this->get('/reports')->assertRedirect(app(FortressRegistry::class)->get('admin')->getLoginUrl());
});

test('a guest of a route with a subclass of the middleware of laravel goes to the fortress of its guard', function () {
    Route::middleware(['web', AuthenticateSubclass::class.':admin'])->get('/reports', fn (): string => 'reports');

    $this->get('/reports')->assertRedirect(app(FortressRegistry::class)->get('admin')->getLoginUrl());
});

test('a guest of a route without a guard goes to the fortress of the default guard', function () {
    config(['auth.defaults.guard' => 'admin']);
    Route::middleware(['web', 'auth'])->get('/reports', fn (): string => 'reports');

    $this->get('/reports')->assertRedirect(app(FortressRegistry::class)->get('admin')->getLoginUrl());
});

test('a guest of a route with several guards goes to the fortress of one of them', function () {
    config(['auth.guards.api' => ['driver' => 'session', 'provider' => 'users']]);
    Route::middleware(['web', 'auth:api,admin'])->get('/reports', fn (): string => 'reports');

    $this->get('/reports')->assertRedirect(app(FortressRegistry::class)->get('admin')->getLoginUrl());
});
