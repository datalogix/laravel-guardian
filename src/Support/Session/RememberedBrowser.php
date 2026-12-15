<?php

namespace Datalogix\Guardian\Support\Session;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * After the remember token of a user changes, its "remember me" cookie on this browser holds the old one:
 * like Laravel's logoutOtherDevices(), it is queued again with the new one.
 */
class RememberedBrowser
{
    /**
     * Does nothing unless the user is the one logged in on the session guard of the fortress (the current or default
     * one without it), on a browser it already remembers.
     */
    public static function keep(Authenticatable $user, ?Fortress $fortress = null): void
    {
        $fortress ??= Guardian::getCurrentOrDefaultFortress();
        $guard = $fortress->auth();

        if (! $guard instanceof SessionGuard || ! $fortress->isCurrentUser($user)) {
            return;
        }

        // Only a browser already remembered gets the cookie again; both methods are protected on SessionGuard.
        (function () use ($user): void {
            if ($this->recaller() !== null) {
                $this->queueRecallerCookie($user);
            }
        })->call($guard);
    }
}
