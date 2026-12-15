<?php

namespace Datalogix\Guardian\Testing\Fixtures\Features;

use Datalogix\Guardian\Features\Feature;

class DashboardFeature extends Feature
{
    protected function defaultRouteSlug(): string
    {
        return 'dashboard';
    }

    protected function defaultRouteName(): string
    {
        return 'dashboard';
    }

    protected function defaultResponse(): string
    {
        // A page without a form: no response after success.
        return '';
    }

    protected function defaultMaxAttempts(): int|false
    {
        return false;
    }

    public function usesAuthenticatedLayout(): bool
    {
        return true;
    }

    protected function page(): string
    {
        return 'dashboard';
    }

    public function registerRoutes(): void
    {
        $this->registerPageRoute($this->getRouteSlug(), $this->fortress->getAuthenticatedMiddleware());
    }
}
