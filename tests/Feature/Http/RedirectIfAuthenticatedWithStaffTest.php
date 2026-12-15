<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Support\Facades\Auth;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.guards.staff', ['driver' => 'session', 'provider' => 'users']);

    $this->withFortresses(fn (): array => [Fortress::make()->basic(), Fortress::make()->admin()->guard('staff')]);
});

test('a user of the guard of the fortress is sent home from its login', function () {
    $this->actingAs($this->createUser(), 'staff');
    // actingAs() already makes it the guard of the request: a real request starts on the default one.
    Auth::shouldUse('web');

    $this->get('/admin/login')->assertRedirect(Guardian::getFortress('admin')->getHomeUrl());
});

test('a user of another guard sees the login of the fortress', function () {
    $this->actingAs($this->createUser(), 'web');

    $this->get('/admin/login')->assertOk();
});
