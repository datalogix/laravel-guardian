<?php

namespace Datalogix\Guardian\Tests\Fixtures;

use Illuminate\Contracts\Auth\Authenticatable;

class NameFingerprint
{
    public function __invoke(Authenticatable $user): string
    {
        return $user->name;
    }
}
