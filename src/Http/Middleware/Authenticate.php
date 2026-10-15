<?php

namespace Datalogix\Guardian\Http\Middleware;

use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Concerns\RedirectsToSignIn;
use Illuminate\Auth\Middleware\Authenticate as BaseAuthenticate;

class Authenticate extends BaseAuthenticate
{
    use RedirectsToSignIn;

    protected function authenticate($request, array $guards): void
    {
        $auth = Guardian::auth();

        if (! $auth->check()) {
            // unauthenticated() always throws.
            $this->unauthenticated($request, $guards);
        }

        $this->auth->shouldUse(Guardian::getGuard());

        $user = $auth->user();

        if (Guardian::cannotAccess($user)) {
            abort(403);
        }
    }

    protected function redirectTo($request): ?string
    {
        return $this->signInUrl();
    }
}
