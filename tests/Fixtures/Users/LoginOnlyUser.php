<?php

namespace Datalogix\Guardian\Tests\Fixtures\Users;

use Illuminate\Database\Eloquent\Model;

/**
 * Users of a `login_only_users` table with a `login` column and no `email` one.
 */
class LoginOnlyUser extends Model
{
    protected $table = 'login_only_users';

    protected $guarded = [];
}
