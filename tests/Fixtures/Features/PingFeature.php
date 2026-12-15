<?php

namespace Datalogix\Guardian\Tests\Fixtures\Features;

use Closure;
use Datalogix\Guardian\Features\Feature;

class PingFeature extends Feature
{
    protected function defaultRouteAction(): Closure
    {
        return fn (): string => 'pong';
    }

    protected function defaultRouteSlug(): string
    {
        return 'ping';
    }

    protected function defaultRouteName(): string
    {
        return 'ping';
    }

    protected function defaultResponse(): string
    {
        return '';
    }

    protected function defaultMaxAttempts(): int|false
    {
        return false;
    }

    protected function page(): string
    {
        return 'ping';
    }

    public function registerRoutes(): void
    {
        $this->registerRoute('get', $this->getRouteSlug(), $this->fortress->getAuthenticatedMiddleware());
    }
}
