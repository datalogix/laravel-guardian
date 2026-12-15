<?php

namespace Datalogix\Guardian\Tests\Fixtures\Users;

use Datalogix\Guardian\Testing\Fixtures\User;

/**
 * Keyed by a string that is no UUID nor ULID, like a code of the application. Its table, `keyed_users`, is created by
 * the test with the key column it needs.
 */
class StringKeyUser extends User
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $table = 'keyed_users';
}
