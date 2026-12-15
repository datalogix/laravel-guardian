<?php

namespace Datalogix\Guardian\Tests\Feature\Auth;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Exceptions\LoginException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Concerns\FailsLoginsFromManyAddresses;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(FailsLoginsFromManyAddresses::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->login(maxAttemptsPerAccount: 3, accountDecaySeconds: 600)]);
});

beforeEach(function () {
    Event::fake([AccountEventRecorded::class]);
});

test('the failures are counted within the window of the fortress', function () {
    $user = $this->createUser(['email' => 'jane@example.com', 'password' => Hash::make('secret123')]);
    $this->failFromManyAddresses('jane@example.com', 3);

    expect($this->loginPauses()[0]->details)->toBe(['count' => 3, 'decay_seconds' => 600]);

    $this->travel(9)->minutes();

    try {
        app(Login::class)(['identifier' => 'jane@example.com', 'password' => 'secret123']);
        $this->fail('The paused account logged in.');
    } catch (LoginException $exception) {
        // One minute left: the singular form.
        expect($exception->getMessage())->toMatch($this->pausedPattern())->toContain('in 1 minute,');
    }

    $this->travel(2)->minutes();

    app(Login::class)(['identifier' => 'jane@example.com', 'password' => 'secret123']);
    $this->assertAuthenticatedAs($user);
});
