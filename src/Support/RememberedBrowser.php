<?php

namespace Datalogix\Guardian\Support;

use Datalogix\Guardian\Guardian;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * After the remember token of a user changes, its "remember me" cookie on this browser holds the old one:
 * like Laravel's logoutOtherDevices(), it is queued again with the new one.
 */
class RememberedBrowser
{
    public static function keep(Authenticatable $user): void
    {
        $guard = Guardian::auth();

        if (! $guard instanceof SessionGuard || (string) $guard->id() !== (string) $user->getAuthIdentifier()) {
            return;
        }

        (fn () => $this->recaller() !== null && $this->queueRecallerCookie($user))->call($guard);
    }
}
