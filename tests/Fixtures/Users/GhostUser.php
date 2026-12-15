<?php

namespace Datalogix\Guardian\Tests\Fixtures\Users;

use Illuminate\Database\Eloquent\Model;

/**
 * Users of a `ghost_users` table a test creates, or leaves unmigrated.
 */
class GhostUser extends Model
{
    protected $table = 'ghost_users';
}
