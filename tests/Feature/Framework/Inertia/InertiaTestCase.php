<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianPluginKit\Testing\Concerns\MakesInertiaRequests;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use PHPUnit\Framework\Attributes\Group;

#[Group('inertia')]
abstract class InertiaTestCase extends TestCase
{
    use MakesInertiaRequests;

    protected function fortresses(): array
    {
        return [Fortress::make()->inertia()->product()->default()];
    }
}
