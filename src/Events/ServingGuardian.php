<?php

namespace Datalogix\Guardian\Events;

use Datalogix\Guardian\Fortress;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Once per request to one of the routes of the fortress, before the page runs: what `Guardian::serving()` listens to.
 */
class ServingGuardian
{
    use Dispatchable;

    public function __construct(
        public readonly Fortress $fortress,
    ) {}
}
