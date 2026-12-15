<?php

namespace Datalogix\Guardian\Tests\Fixtures\Features;

class SamePageAsLoginFeature extends PingFeature
{
    protected function defaultRouteSlug(): string
    {
        return 'other-login';
    }

    protected function defaultRouteName(): string
    {
        return 'other-login';
    }

    protected function page(): string
    {
        return 'login';
    }
}
