<?php

namespace Datalogix\Guardian\Testing\Fixtures;

use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A user that can be restored after being deleted. Its table needs a `deleted_at` column first.
 */
class SoftDeletingUser extends User
{
    use SoftDeletes;
}
