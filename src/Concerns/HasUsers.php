<?php

namespace Datalogix\Guardian\Concerns;

use Datalogix\Guardian\Contracts\FortressUser;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\ForgettingUserData;
use Datalogix\Guardian\Events\RevokingAccess;
use Datalogix\Guardian\Exceptions\UnsavedUserException;
use Datalogix\Guardian\Support\Session\RememberedBrowser;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Who may use the fortress, and what is done to a user: revoking its access, logging it out everywhere, or forgetting it.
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

    public function cannotAccess(Authenticatable $user): bool
    {
        return ! $this->canAccess($user);
    }

    /**
     * For an account taken over: ends its "remember me" and what the plugins revoke, like its sessions, in
     * every fortress. Returns the sessions ended.
     *
     * @param  array<int, string>  $notes  Lines added to the security notification, translated when it is sent, like
     *                                     what a plugin did with it.
     */
    public function logoutEverywhere(Model&Authenticatable $user, array $notes = []): int
    {
        $this->rotateRememberToken($user);

        event($revoking = new RevokingAccess($this, $user, everywhere: true));
        $sessionCount = $revoking->loggedOutSessionCount();

        $this->recordAccountEvent($user, AccountEvent::LoggedOutEverywhere, array_filter([
            'count' => $sessionCount,
            'notes' => $notes,
        ]));

        return $sessionCount;
    }

    /**
     * After something that keeps others out changes, like the two-factor secret of the user, from the browser that
     * changed it: ends the "remember me" of the other browsers, which would log in again, and what the plugins revoke
     * on `RevokingAccess` (without `everywhere`), like the other sessions. This browser stays logged in and keeps its
     * own "remember me".
     */
    public function revokeOtherAccess(Authenticatable $user): void
    {
        $this->rotateRememberToken($user, keepThisBrowser: true);

        if ($user instanceof Model) {
            event(new RevokingAccess($this, $user));
        }
    }

    /**
     * First, before `RevokingAccess`: a listener that throws must not leave the "remember me" working.
     */
    protected function rotateRememberToken(Authenticatable $user, bool $keepThisBrowser = false): void
    {
        // A guard without a provider has no remember token to rotate.
        if (! $provider = $this->findUserProvider()) {
            return;
        }

        $provider->updateRememberToken($user, Str::random(60));

        if ($keepThisBrowser) {
            RememberedBrowser::keep($user, $this);
        }
    }

    /**
     * After the commit, like for a deleted user: what the plugins keep elsewhere doesn't roll back with it.
     *
     * @param  bool  $secretsOnly  For a soft deleted user, who may come back: only its tokens and secrets go.
     *
     * @throws UnsavedUserException When the user was never saved.
     */
    public function forgetUser(Model $user, bool $secretsOnly = false): void
    {
        // A deleted user no longer exists, but keeps its key: only the key tells the plugins whose data to forget.
        if ($user->getKey() === null) {
            throw UnsavedUserException::cannotBeForgotten($user::class);
        }

        $user->getConnection()->afterCommit(fn () => event(new ForgettingUserData($user, $secretsOnly)));
    }

    /**
     * Whether the user is one this fortress logs in: of its model, and let in. A user of another model with the
     * same identifier, like an admin with the e-mail of a customer, is not.
     */
    public function hasUser(Model $user): bool
    {
        $modelClass = $this->findUserModelClass();

        // A guard without a provider, or a provider without a model, logs in no user of a model.
        return $modelClass !== null && $user instanceof Authenticatable && is_a($user, $modelClass) && $this->canAccess($user);
    }
}
