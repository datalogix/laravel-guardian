<?php

namespace Datalogix\Guardian\Tests\Fixtures\Enums;

use Datalogix\Guardian\Contracts\AccountEventType;
use Datalogix\Guardian\Enums\Concerns\HasAccountEventDefaults;

/**
 * Takes a value PlanAccountEvent already has.
 */
enum DuplicatePlanAccountEvent: string implements AccountEventType
{
    use HasAccountEventDefaults;

    case PlanChanged = 'plan_changed';

    public function describe(array $details = []): string
    {
        return '';
    }
}
