<?php

namespace Datalogix\Guardian;

use Illuminate\Support\Facades\Facade;

/**
 * @see GuardianManager
 *
 * @mixin GuardianManager
 * @mixin Fortress
 */
class Guardian extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'guardian';
    }
}
