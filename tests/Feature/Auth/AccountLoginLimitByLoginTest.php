<?php

namespace Datalogix\Guardian\Tests\Feature\Auth;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Concerns\FailsLoginsFromManyAddresses;
use Illuminate\Support\Facades\Event;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(FailsLoginsFromManyAddresses::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->identifierType('login')->login(maxAttemptsPerAccount: 3)]);
});

beforeEach(function () {
    Event::fake([AccountEventRecorded::class]);
});

test('spelling the login another way counts against the same account', function () {
    $this->failFromManyAddresses('Admin1', 1);
    $this->failFromManyAddresses('aDmin1', 1);
    $this->failFromManyAddresses('ADMIN1', 1);

    $this->expectAccountPaused();

    app(Login::class)(['identifier' => 'admin1', 'password' => 'wrong-password']);
});
