<?php

namespace Datalogix\Guardian\Tests\Concerns;

use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

/**
 * For the tests of session fixation and logout: a session id chosen before the request, to check it is not kept.
 */
trait PlantsSessionId
{
    /**
     * Plants the id in the session store, for the actions called directly, and as the cookie of the next request, as a
     * browser would send it.
     */
    protected function plantSessionId(bool $inTheSession = true, bool $asCookie = true): string
    {
        $id = Str::random(40);

        if ($inTheSession) {
            Session::setId($id);
        }

        if ($asCookie) {
            $this->withCookie(config('session.cookie'), $id);
        }

        return $id;
    }
}
