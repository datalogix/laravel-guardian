<?php

namespace Datalogix\Guardian\Http\Middleware;

use Closure;
use Datalogix\Guardian\Exceptions\GuardConfigurationException;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Routing\FortressRoutes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Session\Middleware\AuthenticateSession as BaseAuthenticateSession;

/**
 * Outside the routes of a fortress, it must come after a middleware that makes the request use the fortress's guard,
 * like Guardian's `Authenticate:{id}` or `auth:admin`.
 */
class AuthenticateSession extends BaseAuthenticateSession
{
    /**
     * On the application's own routes, outside any fortress, `$fortressId` tells whose sessions to check:
     * without it, the default fortress's.
     *
     * @throws GuardConfigurationException When the request uses another guard than the fortress's, guests included.
     */
    public function handle($request, Closure $next, ?string $fortressId = null)
    {
        $fortress = $fortressId === null ? Guardian::getCurrentOrDefaultFortress() : Guardian::getFortress($fortressId);

        // On the routes of the fortress its guard is known, even with `Authenticate` removed.
        if (($route = $request->route()) instanceof Route && FortressRoutes::belongsTo($route, $fortress->getId())) {
            $this->auth->shouldUse($fortress->getGuard());
        }

        // Its checks with the user of another guard would log the wrong one out. Guests fail too, so the route fails
        // while it is written, not once a user logs in.
        if ($this->auth->getDefaultDriver() !== $fortress->getGuard()) {
            throw GuardConfigurationException::sessionsOfAnotherGuard($fortress->getId(), $fortress->getGuard(), $this->auth->getDefaultDriver());
        }

        return Guardian::withCurrentFortress($fortress, fn (): mixed => $this->authenticateSession($request, $next));
    }

    protected function authenticateSession(Request $request, Closure $next): mixed
    {
        $this->ensureSessionIsTrusted($request);

        return parent::handle($request, $next);
    }

    /**
     * The checks of the fortress, which only run for a user that is a model, as they read its columns.
     */
    protected function ensureSessionIsTrusted(Request $request): void
    {
        $user = $request->user();

        if (! $request->hasSession() || ! $user instanceof Model) {
            return;
        }

        $fortress = Guardian::getCurrentOrDefaultFortress();

        foreach ($fortress->getSessionChecks() as $check) {
            if (! $check($user, $fortress)) {
                $this->logout($request);
            }
        }
    }

    protected function redirectTo(Request $request)
    {
        return Guardian::getLoginOrHomeUrl();
    }
}
