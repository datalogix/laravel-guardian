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

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()->login(maxAttemptsPerAccount: 3),
        Fortress::make()->basic('members')->path('members')->login(maxAttemptsPerAccount: 3),
    ]);
});

beforeEach(function () {
    Event::fake([AccountEventRecorded::class]);
});

test('fortresses of the same users share the pause', function () {
    $this->createUser(['email' => 'jane@example.com']);
    $this->failFromManyAddresses('jane@example.com', 2);
    Guardian::setCurrentFortress(Guardian::getFortress('members'));
    $this->failFromManyAddresses('jane@example.com', 1);

    $this->expectAccountPaused();

    app(Login::class)(['identifier' => 'jane@example.com', 'password' => 'wrong-password']);
});
