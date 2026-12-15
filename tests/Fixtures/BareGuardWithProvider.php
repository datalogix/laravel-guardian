<?php

namespace Datalogix\Guardian\Tests\Fixtures;

use Datalogix\Guardian\Testing\Fixtures\BareGuard;
use Illuminate\Contracts\Auth\UserProvider;

/**
 * A guard whose provider has no getModel().
 */
class BareGuardWithProvider extends BareGuard
{
    public function getProvider(): UserProvider
    {
        return new BareUserProvider;
    }
}
