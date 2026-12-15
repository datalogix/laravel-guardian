<?php

namespace Datalogix\Guardian\Tests\Feature\Commands;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Admin;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => Admin::class]);
    $app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'admins']);
    $app['config']->set('auth.passwords.admins', ['provider' => 'admins', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 0]);

    $this->withFortresses(fn (): array => [Fortress::make()->basic(), Fortress::make()->admin()->guard('admin')->passwordReset(passwordBroker: 'admins')]);
});

test('the warnings of a fortress of another model are not told', function () {
    $this->createUser(['email' => 'jane@example.com']);

    $this->artisan('guardian:logout', ['users' => ['jane@example.com']])
        ->expectsOutput('[default] Nothing logs the open sessions out on their next request: they last until they expire.')
        ->doesntExpectOutputToContain('[admin]')
        ->assertSuccessful();
});
