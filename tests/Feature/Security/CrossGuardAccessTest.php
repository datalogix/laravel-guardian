<?php

namespace Datalogix\Guardian\Tests\Feature\Security;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Plugins\DashboardPlugin;

use function Orchestra\Testbench\Pest\defineEnvironment;

// Logged in to one guard is not logged in to a fortress of another.

defineEnvironment(function ($app) {
    $app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'users']);

    $this->withFortresses(fn (): array => [
        Fortress::make()->basic(),
        Fortress::make()->admin()->guard('admin')->plugin(DashboardPlugin::make()),
    ]);
});

test('a user of the web guard is sent to the login of the admin fortress', function () {
    $this->actingAs($this->createUser(['email_verified_at' => now()]), 'web');

    $this->get('/admin/dashboard')->assertRedirect(url('/admin/login'));

    $this->assertGuest('admin');
});
