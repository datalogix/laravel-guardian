<?php

namespace Datalogix\Guardian\Tests\Feature\Auth;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Support\Security\AccountLoginLimiter;
use Datalogix\Guardian\Tests\Concerns\FailsLoginsFromManyAddresses;
use Illuminate\Support\Facades\Event;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(FailsLoginsFromManyAddresses::class);

defineEnvironment(function ($app) {
    // A session guard whose provider has no model.
    $app['config']->set('auth.providers.rows', ['driver' => 'database', 'table' => 'users']);
    $app['config']->set('auth.guards.rows', ['driver' => 'session', 'provider' => 'rows']);
    $app['config']->set('auth.passwords.rows', ['provider' => 'rows', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 0]);

    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()->login(maxAttemptsPerAccount: 3),
        Fortress::make()->basic('rows')->path('rows')->guard('rows')->passwordReset(passwordBroker: 'rows')->login(maxAttemptsPerAccount: 3),
    ]);
});

beforeEach(function () {
    Event::fake([AccountEventRecorded::class]);
});

test('a new password ends the pause while a fortress has no users to compare', function () {
    $user = $this->createUser(['email' => 'jane@example.com']);
    $this->failFromManyAddresses('jane@example.com', 3);

    app(AccountLoginLimiter::class)->clearAllFailures($user);

    app(Login::class)(['identifier' => 'jane@example.com', 'password' => 'password']);
    $this->assertAuthenticatedAs($user);
});
