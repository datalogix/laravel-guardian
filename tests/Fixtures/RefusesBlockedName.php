<?php

namespace Datalogix\Guardian\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

class RefusesBlockedName
{
    public function __invoke(Model $user): bool
    {
        return $user->name !== 'Blocked';
    }
}
