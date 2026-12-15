<?php

namespace Datalogix\Guardian\Events;

use Datalogix\Guardian\Fortress;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * This browser logs out, after the `LoggedOut` account event and before the user is: `fortress` is the one logging
 * out, and listeners end what they keep about the browser in every one. The session ends for every guard, so it is
 * dispatched again for the user of each other guard logged in, with the first fortress of that guard. A listener that throws still lets the user
 * out, the exception reaching the caller afterwards. The user is null when it isn't an Eloquent model: with nobody
 * logged in to the fortress, nothing logs out.
 */
class LoggingOut
{
    use Dispatchable;

    public function __construct(
        public readonly Fortress $fortress,
        public readonly ?Model $user,
    ) {}
}
