<?php

namespace Datalogix\Guardian\Events;

use Datalogix\Guardian\Fortress;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Whoever may hold a way into the account loses it: after a new password is saved (before `PasswordChanged`),
 * `revokeOtherAccess()` or logging out everywhere (`everywhere`), or what a plugin dispatches it for.
 * `fortress` is where it happened: listeners end what they keep in every one.
 */
class RevokingAccess
{
    use Dispatchable;

    protected int $loggedOutSessionCount = 0;

    /**
     * @param  bool  $everywhere  This browser too: logging out everywhere. Otherwise it keeps its session.
     */
    public function __construct(
        public readonly Fortress $fortress,
        public readonly Model $user,
        public readonly bool $everywhere = false,
    ) {}

    /**
     * The sessions a listener logged out, returned by `logoutEverywhere()` and ignored otherwise.
     */
    public function addLoggedOutSessions(int $count): void
    {
        $this->loggedOutSessionCount += $count;
    }

    public function loggedOutSessionCount(): int
    {
        return $this->loggedOutSessionCount;
    }
}
