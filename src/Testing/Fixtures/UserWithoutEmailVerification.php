<?php

namespace Datalogix\Guardian\Testing\Fixtures;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * A model of the `users` table without MustVerifyEmail, like an application whose users don't verify their e-mail.
 */
class UserWithoutEmailVerification extends Authenticatable
{
    protected $table = 'users';

    protected $guarded = [];
}
