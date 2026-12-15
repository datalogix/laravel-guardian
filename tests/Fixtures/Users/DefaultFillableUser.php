<?php

namespace Datalogix\Guardian\Tests\Fixtures\Users;

use Datalogix\Guardian\Testing\Fixtures\User;

/**
 * A user model with the $fillable of a new Laravel application.
 */
class DefaultFillableUser extends User
{
    protected $fillable = ['name', 'email', 'password'];
}
