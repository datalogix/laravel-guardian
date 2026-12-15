<?php

namespace Datalogix\Guardian\Tests\Fixtures\Users;

use Illuminate\Database\Eloquent\Model;

/**
 * Users on an `unreachable` connection the test points at no database.
 */
class UnreachableUser extends Model
{
    protected $connection = 'unreachable';

    protected $table = 'users';
}
