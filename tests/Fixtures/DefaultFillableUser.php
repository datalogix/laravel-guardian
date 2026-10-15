<?php

namespace Datalogix\Guardian\Tests\Fixtures;

use Datalogix\GuardianPluginKit\Testing\Fixtures\User;

/**
 * A user model with the $fillable of a new Laravel application.
 */
class DefaultFillableUser extends User
{
    protected $table = 'users';

    protected $fillable = ['name', 'email', 'password'];

    protected $guarded = ['*'];
}
