<?php

namespace Datalogix\Guardian\Tests\Fixtures\Users;

use Datalogix\Guardian\Testing\Fixtures\User;

/**
 * A user naming the default connection, where `User` names none: both point to the same `users` table.
 */
class DefaultConnectionUser extends User
{
    public function getConnectionName(): ?string
    {
        return config('database.default');
    }
}
