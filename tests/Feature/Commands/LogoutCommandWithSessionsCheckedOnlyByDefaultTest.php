<?php

namespace Datalogix\Guardian\Tests\Feature\Commands;

use Datalogix\Guardian\Fortress;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->sessionCheck('here', fn (): bool => true), Fortress::make()->admin()]);
});

test('the warnings of other fortresses are told for a user they keep out', function () {
    $this->createUser(['email' => 'jane@example.com', 'can_access' => false]);

    // Blocked once taken over: the routes of the application don't check it, so its admin sessions last.
    $this->artisan('guardian:logout', ['users' => ['jane@example.com']])
        ->expectsOutputToContain('[admin] Nothing logs the open sessions out on their next request')
        ->assertSuccessful();
});
