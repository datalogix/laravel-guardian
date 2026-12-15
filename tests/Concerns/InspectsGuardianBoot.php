<?php

namespace Datalogix\Guardian\Tests\Concerns;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;

/**
 * What the service provider set up while booting, as the schedule and `php artisan about` show it.
 */
trait InspectsGuardianBoot
{
    protected function scheduledCommands(): string
    {
        return collect($this->app->make(Schedule::class)->events())->map(fn ($event) => $event->command ?? '')->implode('|');
    }

    /**
     * @return array<string, string>
     */
    protected function about(): array
    {
        Artisan::call('about', ['--only' => 'guardian', '--json' => true]);

        return json_decode(Artisan::output(), true)['guardian'];
    }
}
