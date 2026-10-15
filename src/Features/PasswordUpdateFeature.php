<?php

namespace Datalogix\Guardian\Features;

use Datalogix\Guardian\Http\Responses\PasswordUpdateResponse;

class PasswordUpdateFeature extends Feature
{
    protected function defaultRouteAction()
    {
        return $this->resolveComponent('update-password');
    }

    protected function defaultRouteSlug(): string
    {
        return 'account/password';
    }

    protected function defaultRouteName(): string
    {
        return 'auth.account.password';
    }

    protected function defaultResponse(): string
    {
        return PasswordUpdateResponse::class;
    }

    protected function defaultMaxAttempts(): int|false
    {
        return 5;
    }

    public function usesSignedInLayout(): bool
    {
        return true;
    }

    protected function pageName(): string
    {
        return 'update-password';
    }

    public function registerRoutes(): void
    {
        $this->registerPageRoute($this->getRouteSlug(), $this->fortress->getAuthenticatedRouteMiddleware());
    }
}
