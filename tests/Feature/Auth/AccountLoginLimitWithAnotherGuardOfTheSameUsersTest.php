<?php

namespace Datalogix\Guardian\Tests\Feature\Auth;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Concerns\FailsLoginsFromManyAddresses;
use Illuminate\Support\Facades\Event;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(FailsLoginsFromManyAddresses::class);

defineEnvironment(function ($app) {
    $app['config']->set('auth.guards.staff', ['driver' => 'session', 'provider' => 'users']);

    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()->login(maxAttemptsPerAccount: 3),
        Fortress::make()->basic('staff')->path('staff')->guard('staff')->login(maxAttemptsPerAccount: 3),
    ]);
});

beforeEach(function () {
    Event::fake([AccountEventRecorded::class]);
});

test('a fortress of another guard keeps its own pause', function () {
    $user = $this->createUser(['email' => 'jane@example.com']);
    $this->failFromManyAddresses('jane@example.com', 3);

    Guardian::setCurrentFortress(Guardian::getFortress('staff'));
    app(Login::class)(['identifier' => 'jane@example.com', 'password' => 'password']);

    $this->assertAuthenticatedAs($user, 'staff');
});
