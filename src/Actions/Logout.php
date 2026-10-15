<?php

namespace Datalogix\Guardian\Actions;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\SigningOut;
use Datalogix\Guardian\Guardian;
use Illuminate\Auth\SessionGuard;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Session;

class Logout
{
    public function __invoke()
    {
        $user = Guardian::user();

        if ($user instanceof Model) {
            Guardian::recordAccountEvent($user, AccountEvent::Logout);
        }

        event(new SigningOut(Guardian::getCurrentOrDefaultFortress(), $user instanceof Model ? $user : null));
        Guardian::auth()->logout();
        $this->forgetOtherRecallers();

        // Also ends what each fortress kept in the session, like a pending authentication step.
        Session::invalidate();
        Session::regenerateToken();
    }

    /**
     * Invalidating the session signs every fortress out: their "remember me" would sign them back in.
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
