<?php

namespace Datalogix\Guardian\Tests\Fixtures\Features;

use Datalogix\Guardian\Features\Feature;
use Datalogix\Guardian\Tests\Fixtures\Inertia\EndpointsPageController;

/**
 * A page of a plugin limited like the e-mail verification link is.
 */
class ThrottledPageFeature extends Feature
{
    protected function defaultRouteAction()
    {
        return EndpointsPageController::class;
    }

    protected function defaultRouteSlug(): string
    {
        return 'throttled';
    }

    protected function defaultRouteName(): string
    {
        return 'throttled';
    }

    protected function defaultResponse(): string
    {
        return '';
    }

    protected function defaultMaxAttempts(): int|false
    {
        return 5;
    }

    protected function pageName(): string
    {
        return 'throttled';
    }

    public function registerRoutes(): void
    {
        $this->registerPageRoute($this->getRouteSlug(), [...$this->fortress->getAuthMiddleware(), $this->throttleMiddleware()]);
    }
}
