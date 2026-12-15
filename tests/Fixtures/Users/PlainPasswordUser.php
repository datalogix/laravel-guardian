<?php

namespace Datalogix\Guardian\Tests\Fixtures\Users;

use Datalogix\Guardian\Testing\Fixtures\User;
use Illuminate\Support\Arr;

/**
 * A model like the ones of apps that predate the "hashed" cast: it stores the
 * password exactly as it is given.
 */
class PlainPasswordUser extends User
{
    protected function casts(): array
    {
        return Arr::except(parent::casts(), 'password');
    }
}
