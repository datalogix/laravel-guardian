<?php

namespace Datalogix\Guardian\Tests\Fixtures\Users;

use Datalogix\Guardian\Testing\Fixtures\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

/**
 * Keyed by a UUID. Its table, `keyed_users`, is created by the test with the key column it needs.
 */
class UuidKeyUser extends User
{
    use HasUuids;

    protected $table = 'keyed_users';
}
