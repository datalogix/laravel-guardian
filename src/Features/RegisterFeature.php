<?php

namespace Datalogix\Guardian\Features;

use Datalogix\Guardian\Http\Middleware\RedirectIfAuthenticated;
use Datalogix\Guardian\Http\Responses\RegisterResponse;

class RegisterFeature extends Feature
{
    protected function defaultRouteSlug(): string
    {
        return 'register';
    }

    protected function defaultRouteName(): string
    {
        return 'auth.register';
    }

    protected function defaultResponse(): string
    {
        return RegisterResponse::class;
    }

    protected function defaultMaxAttempts(): int|false
    {
        return 2;
    }

    protected function page(): string
    {
        return 'register';
    }

    public function registerRoutes(): void
    {
        $this->registerPageRoute($this->getRouteSlug(), RedirectIfAuthenticated::class);
    }
}
