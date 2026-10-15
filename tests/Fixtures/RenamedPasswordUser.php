<?php

namespace Datalogix\Guardian\Tests\Fixtures;

use Datalogix\GuardianPluginKit\Testing\Fixtures\User;

/**
 * Keeps its password in another column. Its table needs a `secret_hash` column first.
 */
class RenamedPasswordUser extends User
{
    protected $table = 'users';

    protected $authPasswordName = 'secret_hash';
}
