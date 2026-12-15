<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Prunables\RecordingPrunable;
use Datalogix\Guardian\Tests\Concerns\InspectsGuardianBoot;
use Illuminate\Console\Scheduling\Schedule;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(InspectsGuardianBoot::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->prunable('plans', RecordingPrunable::class)]);
});

test('booting leaves the schedule unmade until it is needed', function () {
    expect($this->app->resolved(Schedule::class))->toBeFalse();

    expect($this->scheduledCommands())->toContain('guardian:prune');
});

test('pruning runs daily on one server without overlapping', function () {
    $event = collect($this->app->make(Schedule::class)->events())->first(fn ($event): bool => str_contains($event->command ?? '', 'guardian:prune'));

    expect($event)->not->toBeNull();
    expect($event->expression)->toBe('0 0 * * *');
    expect($event->onOneServer)->toBeTrue();
    expect($event->withoutOverlapping)->toBeTrue();
});
