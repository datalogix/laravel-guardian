<?php

namespace Datalogix\Guardian\Tests\Feature\Auth;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Concerns\FailsLoginsFromManyAddresses;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(FailsLoginsFromManyAddresses::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()]);
});

beforeEach(function () {
    Event::fake([AccountEventRecorded::class]);
});

test('the limit per account is off by default', function () {
    $user = $this->createUser(['email' => 'jane@example.com', 'password' => Hash::make('secret123')]);

    $this->failFromManyAddresses('jane@example.com', 10);
    app(Login::class)(['identifier' => 'jane@example.com', 'password' => 'secret123']);

    $this->assertAuthenticatedAs($user);
});
