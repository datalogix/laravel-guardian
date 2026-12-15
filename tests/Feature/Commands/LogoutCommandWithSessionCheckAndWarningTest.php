<?php

namespace Datalogix\Guardian\Tests\Feature\Commands;

use Datalogix\Guardian\Fortress;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()
            ->sessionCheck('name', fn (): bool => true)
            ->logoutWarning('name', fn (): string => 'Blocked users stay logged in until they come back.'),
    ]);
});

test('a session check leaves only the warnings of the plugins', function () {
    $this->createUser(['email' => 'jane@example.com']);

    $this->artisan('guardian:logout', ['users' => ['jane@example.com']])
        ->expectsOutput('[default] Blocked users stay logged in until they come back.')
        ->doesntExpectOutputToContain('Nothing logs the open sessions out')
        ->assertSuccessful();
});
