<?php

namespace Datalogix\Guardian\Http\Middleware;

use Closure;
use Datalogix\Guardian\Guardian;
use Illuminate\Auth\Middleware\Authenticate as BaseAuthenticate;
use Illuminate\Http\Request;

class Authenticate extends BaseAuthenticate
{
    /**
     * Its parameter is the id of a fortress, not a guard: that fortress is the current one for the rest of the request,
     * like on a route of the application. Without it, the current fortress, or else the default one.
     *
     * @param  string  ...$guards
     */
    public function handle($request, Closure $next, ...$guards)
    {
        $fortressId = $guards[0] ?? null;

        if ($fortressId === null) {
            return parent::handle($request, $next);
        }

        return Guardian::withCurrentFortress(Guardian::getFortress($fortressId), fn (): mixed => parent::handle($request, $next));
    }

    /**
     * The guard of the fortress of the request. A user it keeps out gets a 403.
     *
     * @param  array<int, string>  $guards
     */
    protected function authenticate($request, array $guards): void
    {
        $fortressGuard = Guardian::auth();

        if (! $fortressGuard->check()) {
            // unauthenticated() always throws, with the guard of the fortress for a handler telling them apart.
            $this->unauthenticated($request, [Guardian::getGuard()]);
        }

        // From here on the request reads the guard of the fortress: `AuthenticateSession`, `$request->user()` and
        // `EmailVerificationRequest` check that user, not the one of the default guard.
        $this->auth->shouldUse(Guardian::getGuard());

        $user = $fortressGuard->user();

        if (Guardian::cannotAccess($user)) {
            abort(403);
        }
    }

    protected function redirectTo(Request $request): ?string
    {
        $url = Guardian::getLoginOrHomeUrl();

        // Without a login page, home may be this very page: sending the guest there again would loop.
        if (rtrim($url, '/') === rtrim($request->url(), '/')) {
            abort(401);
        }

        return $url;
    }
}
