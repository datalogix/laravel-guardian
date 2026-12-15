<?php

namespace Datalogix\Guardian\Tests\Feature\Commands;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Fixtures\Prunables\FailingPrunable;
use Illuminate\Support\Facades\Exceptions;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->prunable('broken', FailingPrunable::class)]);
});

test('when every prunable fails it does not say there was nothing to prune', function () {
    Exceptions::fake();

    $this->artisan('guardian:prune')
        ->expectsOutput('Could not prune [broken]: The table is gone.')
        ->doesntExpectOutput('Nothing to prune.')
        ->assertFailed();
});
