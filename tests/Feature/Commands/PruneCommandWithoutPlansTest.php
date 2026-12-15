<?php

namespace Datalogix\Guardian\Tests\Feature\Commands;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Prunables\RecordingPrunable;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->prunable('plans', RecordingPrunable::class)->withoutPrunable('plans')->withoutPrunable('missing')]);
});

test('a removed prunable is not run', function () {
    $this->artisan('guardian:prune')
        ->expectsOutput('Nothing to prune.')
        ->assertSuccessful();

    expect(RecordingPrunable::$runs)->toBe([]);
});
