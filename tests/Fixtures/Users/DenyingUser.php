<?php

namespace Datalogix\Guardian\Tests\Fixtures\Users;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\User;

/**
 * A user no fortress lets in, for registering, where the new user can't be given `can_access`.
 */
class DenyingUser extends User
{
    public function canAccessFortress(Fortress $fortress): bool
    {
        return false;
    }
}
