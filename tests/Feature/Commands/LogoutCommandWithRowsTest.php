<?php

namespace Datalogix\Guardian\Tests\Feature\Commands;

use Datalogix\Guardian\Fortress;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set([
        'auth.providers.rows' => ['driver' => 'database', 'table' => 'users'],
        'auth.guards.rows' => ['driver' => 'session', 'provider' => 'rows'],
        'auth.passwords.rows' => ['provider' => 'rows', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 0],
    ]);

    $this->withFortresses(fn (): array => [Fortress::make()->basic(), Fortress::make()->basic('rows')->path('rows')->guard('rows')->passwordReset(passwordBroker: 'rows')]);
});

test('a fortress without a user model fails with a message', function () {
    $this->artisan('guardian:logout', ['users' => ['jane@example.com'], '--fortress' => 'rows'])
        ->expectsOutput("The fortress [rows] has no user model: its users can't be found.")
        ->assertFailed();
});

test('a fortress without a user model tells no warnings', function () {
    $this->createUser(['email' => 'jane@example.com']);

    $this->artisan('guardian:logout', ['users' => ['jane@example.com']])
        ->expectsOutput('Logged out jane@example.com (0 session(s)).')
        ->doesntExpectOutputToContain('[rows]')
        ->assertSuccessful();
});
