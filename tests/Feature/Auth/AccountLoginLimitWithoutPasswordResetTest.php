<?php

namespace Datalogix\Guardian\Tests\Feature\Auth;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Exceptions\LoginException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Concerns\FailsLoginsFromManyAddresses;
use Illuminate\Support\Facades\Event;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(FailsLoginsFromManyAddresses::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->id('app')->login(maxAttemptsPerAccount: 3)->default()]);
});

beforeEach(function () {
    Event::fake([AccountEventRecorded::class]);
});

test('the pause suggests a reset only when the fortress has one', function () {
    $this->createUser(['email' => 'jane@example.com']);
    $this->failFromManyAddresses('jane@example.com', 3);

    try {
        app(Login::class)(['identifier' => 'jane@example.com', 'password' => 'wrong-password']);
        $this->fail('The limit did not hold.');
    } catch (LoginException $exception) {
        expect($exception->getMessage())->toMatch($this->pausedPattern(canResetPassword: false));
    }
});
