<?php

namespace Datalogix\Guardian\Events;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Support\Flow\LoginAttempt;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Dispatched once a user is logged in by Guardian, in any fortress, after the `LoggedIn` account event and
 * before the `afterLogin()` callbacks: unlike Laravel's `Illuminate\Auth\Events\Login`, not on any `Auth::login()`,
 * like the application logging in as the user to impersonate it. `login->context` is what the steps passed along,
 * never to be kept.
 */
class LoggedIn
{
    use Dispatchable;

    public readonly Authenticatable $user;

    public function __construct(
        public readonly Fortress $fortress,
        public readonly LoginAttempt $login,
    ) {
        $this->user = $login->user;
    }
}
