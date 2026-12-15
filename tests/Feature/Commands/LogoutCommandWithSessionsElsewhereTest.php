<?php

namespace Datalogix\Guardian\Tests\Feature\Commands;

use Datalogix\Guardian\Fortress;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic(), Fortress::make()->admin()->sessionCheck('elsewhere', fn (): bool => true)]);
});

test('the command warns about every fortress of the user not only the one given', function () {
    $this->createUser(['email' => 'jane@example.com']);

    $this->artisan('guardian:logout', ['users' => ['jane@example.com'], '--fortress' => 'admin'])
        ->expectsOutputToContain('[default] Nothing logs the open sessions out on their next request')
        ->doesntExpectOutputToContain('[admin]')
        ->assertSuccessful();
});
