<?php

namespace Datalogix\Guardian\Tests\Fixtures\Users;

use Datalogix\Guardian\Testing\Fixtures\User;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

/**
 * Keyed by a ULID. Its table, `keyed_users`, is created by the test with the key column it needs.
 */
class UlidKeyUser extends User
{
    use HasUlids;

    protected $table = 'keyed_users';
}
