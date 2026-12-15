<?php

namespace Datalogix\Guardian\Tests\Feature\Commands;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Prunables\RecordingPrunable;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic(),
        Fortress::make()->admin()->prunable('plans', RecordingPrunable::class),
    ]);
});

test('a prunable of a fortress other than the default runs', function () {
    $this->artisan('guardian:prune', ['--days' => ['plans=7']])
        ->expectsOutput('Pruned 3 plan(s).')
        ->assertSuccessful();

    expect(RecordingPrunable::$runs)->toBe([[['default', 'admin'], 7]]);
});
