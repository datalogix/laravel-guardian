<?php

namespace Datalogix\Guardian\Http\Middleware;

use Closure;
use Datalogix\Guardian\Guardian;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated as BaseRedirectIfAuthenticated;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated extends BaseRedirectIfAuthenticated
{
    /**
     * The guard of the fortress of the request, whatever `$guards` says. A user it keeps out is a guest here: it may
     * log in with an account that has access.
     */
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        if (Guardian::auth()->check() && Guardian::cannotAccess(Guardian::user())) {
            return $next($request);
        }

        return parent::handle($request, $next, Guardian::getGuard());
    }

    protected function redirectTo(Request $request): ?string
    {
        return Guardian::getHomeUrl();
    }
}
