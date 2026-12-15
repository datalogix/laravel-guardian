<?php

namespace Datalogix\Guardian\Tests\Fixtures;

use Datalogix\Guardian\Support\Database\ForgetsUsers;
use Datalogix\Guardian\Support\Database\HasTable;

/**
 * The table of a plugin, as the core uses neither trait itself: PHPStan analyses them through this class.
 */
class PlanTable
{
    use ForgetsUsers, HasTable;

    public function table(): string
    {
        return 'plans';
    }
}
