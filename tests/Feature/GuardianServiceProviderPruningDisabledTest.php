<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianPluginKit\Testing\Fixtures\Plugins\RecordingPrunable;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Console\Scheduling\Schedule;

class GuardianServiceProviderPruningDisabledTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->prunable('plans', RecordingPrunable::class)];
    }

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('guardian.prune.schedule', false);
    }

    public function test_pruning_is_not_scheduled_when_disabled(): void
    {
        $events = collect($this->app->make(Schedule::class)->events())
            ->map(fn ($event) => $event->command ?? '')
            ->implode('|');

        $this->assertStringNotContainsString('guardian:prune', $events);
    }

    public function test_the_command_is_still_available_to_schedule_by_hand(): void
    {
        $this->assertArrayHasKey('guardian:prune', $this->app['Illuminate\Contracts\Console\Kernel']->all());
    }
}
