<?php

namespace Datalogix\Guardian\Tests\Fixtures\Enums;

use Datalogix\Guardian\Contracts\AccountEventType;
use Datalogix\Guardian\Enums\Concerns\HasAccountEventDefaults;

enum IntBackedAccountEvent: int implements AccountEventType
{
    use HasAccountEventDefaults;

    case PlanChanged = 1;

    public function describe(array $details = []): string
    {
        return '';
    }
}
