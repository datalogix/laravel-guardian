<?php

namespace Datalogix\Guardian\Http\Controllers;

use Datalogix\Guardian\Actions\Logout as LogoutAction;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Support\Facades\Session;

class LogoutController
{
    /**
     * @return Responsable
     */
    public function __invoke()
    {
        $fortress = Guardian::getCurrentOrDefaultFortress();

        // Nobody logged in here: the session of another fortress stays, but a login left waiting on a step here,
        // like a second factor, starts over, in a new session.
        if (! $fortress->user() instanceof Authenticatable) {
            $flow = app(PostAuthenticationFlow::class);

            if ($flow->findPendingLogin($fortress) !== null) {
                $flow->abandon($fortress);
                Session::regenerate();
            }
        } else {
            app(LogoutAction::class)();
        }

        return $fortress->getLogoutFeature()->makeResponse();
    }
}
