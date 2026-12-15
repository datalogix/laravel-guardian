<?php

namespace Datalogix\Guardian\Tests\Fixtures\Features;

use Datalogix\Guardian\Features\LoginFeature;

class CustomSlugLoginFeature extends LoginFeature
{
    protected function defaultRouteSlug(): string
    {
        return 'enter';
    }
}
