<?php

namespace Datalogix\Guardian\Actions;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\LoggingOut;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Auth\SessionGuard;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Session;

class Logout
{
    public function __invoke(): void
    {
        $fortress = Guardian::getCurrentOrDefaultFortress();
        $user = $fortress->user();

        // A listener that fails still lets the user out: the exception reaches the caller afterwards.
        try {
            $this->recordLogout($fortress, $user instanceof Model ? $user : null);

            foreach ($this->otherFortressesLoggedIn($fortress) as [$other, $otherUser]) {
                $this->recordLogout($other, $otherUser);
            }
        } finally {
            $fortress->auth()->logout();
            $this->forgetOtherRecallers();

            // Also ends what each fortress kept in the session, like a pending authentication step.
            Session::invalidate();
            Session::regenerateToken();
        }
    }

    protected function recordLogout(Fortress $fortress, ?Model $user): void
    {
        if ($user instanceof Model) {
            $fortress->recordAccountEvent($user, AccountEvent::LoggedOut);
        }

        event(new LoggingOut($fortress, $user));
    }

    /**
     * Invalidating the session logs out the users of the other guards too: each is recorded with the first fortress
     * of its guard. Only those the session holds: a "remember me" alone is forgotten without logging anybody in.
     *
     * @return list<array{Fortress, Model}>
     */
    protected function otherFortressesLoggedIn(Fortress $current): array
    {
        $loggedIn = [];

        foreach (Guardian::getFortresses() as $fortress) {
            $guard = Auth::guard($fortress->getGuard());

            if ($fortress->getGuard() === $current->getGuard() || isset($loggedIn[$fortress->getGuard()])
                || ! $guard instanceof SessionGuard || ! Session::has($guard->getName())) {
                continue;
            }

            if (($user = $guard->user()) instanceof Model) {
                $loggedIn[$fortress->getGuard()] = [$fortress, $user];
            }
        }

        return array_values($loggedIn);
    }

    /**
     * Invalidating the session logs every fortress out: their "remember me" would log them back in.
     */
    protected function forgetOtherRecallers(): void
    {
        foreach (Guardian::getFortresses() as $fortress) {
            $guard = Auth::guard($fortress->getGuard());

            if ($guard instanceof SessionGuard && request()->cookies->has($guard->getRecallerName())) {
                Cookie::queue(Cookie::forget($guard->getRecallerName()));
            }
        }
    }
}
