<?php

namespace Datalogix\Guardian\Events;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Support\SignIn;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Dispatched once a user is signed in by Guardian, in any fortress, after its `afterSignIn()` callbacks:
 * not on any Login, like the application signing in as the user to impersonate it.
 */
class SignedIn
{
    use Dispatchable;

    public function __construct(
        public readonly Fortress $fortress,
        public readonly SignIn $signIn,
    ) {}
}
