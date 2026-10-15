<?php

namespace Datalogix\Guardian\Features;

use Datalogix\Guardian\Http\Controllers\LogoutController;
use Datalogix\Guardian\Http\Responses\LogoutResponse;

class LogoutFeature extends Feature
{
    protected function defaultRouteAction()
    {
        return LogoutController::class;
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

    protected function pageName(): string
    {
        return 'logout';
    }

    public function registerRoutes(): void
    {
        // Without the middleware of the signed-in pages: a user the fortress keeps out, or that one of
        // them refuses, must still be able to sign out. A guest is just sent on.
        $this->registerRoute('any', $this->getRouteSlug());
    }
}
