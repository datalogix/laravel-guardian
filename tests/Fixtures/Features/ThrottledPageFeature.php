<?php

namespace Datalogix\Guardian\Tests\Fixtures\Features;

use Datalogix\Guardian\Features\Feature;
use Datalogix\Guardian\Tests\Fixtures\Inertia\EndpointsPageController;

/**
 * An Inertia page with endpoints whose middleware has a throttle: the adapter takes it off both, as the actions
 * limit their own attempts.
 */
class ThrottledPageFeature extends Feature
{
    protected function defaultRouteAction(): string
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

    protected function page(): string
    {
        return 'throttled';
    }

    public function registerRoutes(): void
    {
        $this->registerPageRoute($this->getRouteSlug(), [...$this->fortress->getAuthenticatedMiddlewareBeforeRequirements(), $this->throttleMiddleware()]);
    }
}
