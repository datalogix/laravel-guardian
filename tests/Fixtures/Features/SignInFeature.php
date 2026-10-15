<?php

namespace Datalogix\Guardian\Tests\Fixtures\Features;

use Datalogix\Guardian\Features\LoginFeature;

class SignInFeature extends LoginFeature
{
    protected function defaultRouteSlug(): string
    {
        return 'sign-in';
    }
}
