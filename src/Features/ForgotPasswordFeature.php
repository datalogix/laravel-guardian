<?php

namespace Datalogix\Guardian\Features;

use Datalogix\Guardian\Http\Middleware\RedirectIfAuthenticated;
use Datalogix\Guardian\Http\Responses\ForgotPasswordResponse;

class ForgotPasswordFeature extends Feature
{
    protected function defaultRouteSlug(): string
    {
        return 'forgot-password';
    }

    protected function defaultRouteName(): string
    {
        return 'auth.password.forgot';
    }

    protected function defaultResponse(): string
    {
        return ForgotPasswordResponse::class;
    }

    protected function defaultMaxAttempts(): int|false
    {
        return 3;
    }

    protected function page(): string
    {
        return 'forgot-password';
    }

    public function registerRoutes(): void
    {
        $this->registerPageRoute($this->getRouteSlug(), RedirectIfAuthenticated::class);
    }
}
