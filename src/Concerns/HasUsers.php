<?php

namespace Datalogix\Guardian\Concerns;

use Datalogix\Guardian\Contracts\FortressUser;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\RevokingAccess;
use Datalogix\Guardian\Events\SignedOutEverywhere;
use Datalogix\Guardian\Exceptions\UnsupportedAuthGuardException;
use Datalogix\Guardian\Support\UserData;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Who may use the fortress, and what is done to a user: signing it out everywhere, or forgetting it.
 */
trait HasUsers
{
    public function canAccess(Authenticatable $user): bool
    {
        if (! $user instanceof FortressUser) {
            return true;
        }

        return $user->canAccessFortress($this);
    }

    /**
     * For an account taken over: ends its "remember me" and what the plugins revoke, like its sessions, in
     * every fortress. Returns the sessions ended.
     *
     * @param  array<int, string>  $notes  Lines added to the security alert, translated when it is sent, like
     *                                     what a plugin did with it.
     */
    public function signOutEverywhere(Model $user, array $notes = []): int
    {
        event($revoking = new RevokingAccess($this, $user, everywhere: true));
        $sessions = $revoking->sessions();

        try {
            $this->authProvider()->updateRememberToken($user, Str::random(60));
        } catch (UnsupportedAuthGuardException) {
            // A guard without a provider has no remember token to rotate.
        }

        event(new SignedOutEverywhere($this, $user, $sessions));
        $this->recordAccountEvent($user, AccountEvent::SignedOutEverywhere, array_filter([
            'count' => $sessions,
            'notes' => $notes,
        ]));

        return $sessions;
    }

    public function forgetUser(Model $user): void
    {
        app(UserData::class)->forget($user);
    }

    public function cannotAccess(Authenticatable $user): bool
    {
        return ! $this->canAccess($user);
    }
}
