<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Guardian;
use Datalogix\GuardianPluginKit\Testing\TestCase;

/**
 * Right after `composer require`: no fortress yet, and artisan has to keep working.
 */
class GuardianServiceProviderNoFortressTest extends TestCase
{
    protected function fortresses(): array
    {
        return [];
    }

    public function test_artisan_runs_before_any_fortress_is_registered(): void
    {
        $this->assertSame([], Guardian::getFortresses());

        $this->artisan('about')->assertSuccessful();
    }
}
