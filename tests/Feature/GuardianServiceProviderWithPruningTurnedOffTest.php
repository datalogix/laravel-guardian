<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Prunables\RecordingPrunable;
use Datalogix\Guardian\Tests\Concerns\InspectsGuardianBoot;
use Illuminate\Contracts\Console\Kernel;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(InspectsGuardianBoot::class);

defineEnvironment(function ($app) {
    $app['config']->set('guardian.prune.schedule', false);

    $this->withFortresses(fn (): array => [Fortress::make()->basic()->prunable('plans', RecordingPrunable::class)]);
});

test('pruning is not scheduled when disabled but can be by hand', function () {
    expect($this->scheduledCommands())->not->toContain('guardian:prune');
    expect($this->app[Kernel::class]->all())->toHaveKey('guardian:prune');
    expect($this->about()['pruning'])->toBe('not scheduled');
});
