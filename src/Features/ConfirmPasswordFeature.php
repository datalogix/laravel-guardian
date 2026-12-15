<?php

namespace Datalogix\Guardian\Features;

use Datalogix\Guardian\Http\Responses\ConfirmPasswordResponse;

class ConfirmPasswordFeature extends Feature
{
    protected function defaultRouteSlug(): string
    {
        return 'confirm-password';
    }

    protected function defaultRouteName(): string
    {
        return 'auth.password.confirm';
    }

    protected function defaultResponse(): string
    {
        return ConfirmPasswordResponse::class;
    }

    protected function defaultMaxAttempts(): int|false
    {
        return 5;
    }

    protected function page(): string
    {
        return 'confirm-password';
    }

    public function registerRoutes(): void
    {
        $this->registerPageRoute($this->getRouteSlug(), $this->exemptPageMiddleware());
    }
}
