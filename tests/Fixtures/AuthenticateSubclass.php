<?php

namespace Datalogix\Guardian\Tests\Fixtures;

use Illuminate\Auth\Middleware\Authenticate;

/**
 * An application's own `Authenticate`, like `App\Http\Middleware\Authenticate`.
 */
class AuthenticateSubclass extends Authenticate {}
