<?php

namespace Datalogix\Guardian\Tests\Feature\Commands;

use Datalogix\Guardian\Fortress;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()]);
});

test('without anything to prune it says so', function () {
    $this->artisan('guardian:prune')
        ->expectsOutput('Nothing to prune.')
        ->assertSuccessful();
});

test('days without anything to prune say so', function () {
    $this->artisan('guardian:prune', ['--days' => ['plans=5']])
        ->expectsOutput('There is nothing named [plans] to prune: nothing is pruned.')
        ->assertFailed();
});
