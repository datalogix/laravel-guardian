<?php

namespace Datalogix\Guardian\Tests\Feature\Commands;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Prunables\RecordingPrunable;
use Datalogix\Guardian\Tests\Fixtures\Prunables\FailingPrunable;
use Illuminate\Support\Facades\Exceptions;
use RuntimeException;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->prunable('broken', FailingPrunable::class)->prunable('plans', RecordingPrunable::class)]);
});

test('a prunable that fails does not stop the others', function () {
    Exceptions::fake();

    $this->artisan('guardian:prune')
        ->expectsOutput('Could not prune [broken]: The table is gone.')
        ->expectsOutput('Pruned 3 plan(s).')
        ->assertFailed();

    expect(RecordingPrunable::$runs)->toBe([[['default'], null]]);
    Exceptions::assertReported(fn (RuntimeException $exception): bool => $exception->getMessage() === 'The table is gone.');
});
