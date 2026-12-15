<?php

namespace Datalogix\Guardian\Tests\Fixtures\Users;

use Datalogix\Guardian\Testing\Fixtures\User;

/**
 * Keeps its password in another column. Its table needs a `secret_hash` column first.
 */
class RenamedPasswordUser extends User
{
    protected $authPasswordName = 'secret_hash';
}
