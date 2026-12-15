<?php

namespace Datalogix\Guardian\Features;

use Datalogix\Guardian\Http\Controllers\LogoutController;
use Datalogix\Guardian\Http\Responses\LogoutResponse;
use Illuminate\Routing\Router;

class LogoutFeature extends Feature
{
    protected function defaultRouteAction(): string
    {
        return LogoutController::class;
    }

    /**
     * The route of logging out takes any method, so its aliases do too: a form posting to one keeps its token.
     */
    protected function aliasMethods(): array
    {
        return Router::$verbs;
    }

    protected function defaultRouteSlug(): string
    {
        return 'logout';
    }

    protected function defaultRouteName(): string
    {
        return 'auth.logout';
    }

    protected function defaultResponse(): string
    {
        return LogoutResponse::class;
    }

    protected function defaultMaxAttempts(): int|false
    {
        return false;
    }

    protected function page(): string
    {
        return 'logout';
    }

    public function registerRoutes(): void
    {
        // Without the middleware of the logged-in pages: a user the fortress keeps out, or that one of them refuses,
        // must still be able to log out. Any method, so a plain link logs out: a GET skips the CSRF check, so another
        // site can log users out, which the docs accept; for POST only, `logout()` takes a controller refusing GET.
        $this->registerRoute('any', $this->getRouteSlug(), $this->throttleMiddleware() ?? []);
    }
}
