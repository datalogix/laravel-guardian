<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Testing\Fixtures\Admin;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => Admin::class]);
    $app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'admins']);
    $app['config']->set('auth.passwords.admins', ['provider' => 'admins', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 0]);

    $this->withFortresses(fn (): array => [
        Fortress::make()->basic(),
        Fortress::make()->admin('sso')->path('sso')->guard('admin')->login(false)->passwordReset(passwordBroker: 'admins'),
        Fortress::make()->admin()->guard('admin')->passwordReset(passwordBroker: 'admins'),
    ]);
});

beforeEach(function () {
    // As in a request: Laravel sets its default destination when the HTTP kernel is
    // made, before the application's and before Guardian wraps them.
    $this->app->make(HttpKernel::class);
});

test('a fortress of the guard without a login page is passed over', function () {
    Route::middleware(['web', 'auth:admin'])->get('/reports', fn (): string => 'reports');

    $this->get('/reports')->assertRedirect(app(FortressRegistry::class)->get('admin')->getLoginUrl());
});
