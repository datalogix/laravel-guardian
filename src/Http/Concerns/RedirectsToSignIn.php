<?php

namespace Datalogix\Guardian\Http\Concerns;

use Datalogix\Guardian\Guardian;

trait RedirectsToSignIn
{
    /**
     * A fortress without the login may still sign in another way; without any, home is all that is left.
     */
    protected function signInUrl(): ?string
    {
        return Guardian::signInUrl() ?? Guardian::getHomeUrl();
    }
}
