<?php

namespace Datalogix\Guardian\Listeners;

use Datalogix\Guardian\Events\PasswordChanged;
use Datalogix\Guardian\Support\Security\AccountLoginLimiter;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * The owner who resets or changes the password, after the account was paused, logs in again at once.
 *
 * Bound `scoped`: a reset dispatches both events, and the pauses of a user are cleared once per new password, so a
 * later change in the same process, like a console command, clears them again.
 */
class ClearAccountLoginFailures
{
    /**
     * @var array<string, string> The user => the hash of the password their pauses were cleared for.
     */
    protected array $cleared = [];

    public function __construct(protected AccountLoginLimiter $limiter) {}

    public function handle(PasswordReset|PasswordChanged $event): void
    {
        if (! $event->user instanceof Model || ! $event->user instanceof Authenticatable) {
            return;
        }

        $key = $event->user::class.':'.$event->user->getKey();
        // Hashed with a new salt each time: the same password saved again is another one here.
        $password = (string) $event->user->getAuthPassword();

        if (($this->cleared[$key] ?? null) === $password) {
            return;
        }

        $this->cleared[$key] = $password;
        $this->limiter->clearAllFailures($event->user);
    }
}
