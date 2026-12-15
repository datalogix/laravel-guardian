<?php

namespace Datalogix\Guardian\Tests\Feature\Commands;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Prunables\RecordingPrunable;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()->prunable('plans', RecordingPrunable::class),
        Fortress::make()->admin()->prunable('plans', RecordingPrunable::class),
    ]);
});

test('a prunable of two fortresses runs once', function () {
    $this->artisan('guardian:prune')
        ->expectsOutput('Pruned 3 plan(s).')
        ->assertSuccessful();

    expect(RecordingPrunable::$runs)->toBe([[['default', 'admin'], null]]);
});
