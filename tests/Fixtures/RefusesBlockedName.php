<?php

namespace Datalogix\Guardian\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

/**
 * A session check given as a class, which the container makes.
 */
class RefusesBlockedName
{
    public function __invoke(Model $user): bool
    {
        return $user->name !== 'Blocked';
    }
}
