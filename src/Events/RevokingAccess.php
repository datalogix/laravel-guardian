<?php

namespace Datalogix\Guardian\Events;

use Datalogix\Guardian\Fortress;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Whoever may hold a way into the account loses it: after a new password, or signing out everywhere,
 * or what a plugin dispatches it for. Listeners end what they keep, in every fortress.
 */
class RevokingAccess
{
    use Dispatchable;

    /**
     * @param  bool  $everywhere  This browser too: signing out everywhere. Otherwise it keeps its session.
     */
    public function __construct(
        public readonly Fortress $fortress,
        public readonly Model $user,
        public readonly bool $everywhere = false,
    ) {}

    protected int $sessions = 0;

    /**
     * The sessions a listener signed out, told by `signOutEverywhere()`.
     */
    public function addSessions(int $count): void
    {
        $this->sessions += $count;
    }

    public function sessions(): int
    {
        return $this->sessions;
    }
}
