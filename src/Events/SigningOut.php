<?php

namespace Datalogix\Guardian\Events;

use Datalogix\Guardian\Fortress;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * The user signs out of this browser, in every fortress, while still signed in: listeners end what they keep
 * about this browser.
 */
class SigningOut
{
    use Dispatchable;

    public function __construct(
        public readonly Fortress $fortress,
        public readonly ?Model $user,
    ) {}
}
