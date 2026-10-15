<?php

namespace Datalogix\Guardian\Tests\Fixtures;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianPluginKit\Testing\Fixtures\User;

/**
 * A user no fortress lets in.
 */
class DenyingUser extends User
{
    protected $table = 'users';

    public function canAccessFortress(Fortress $fortress): bool
    {
        return false;
    }
}
