<?php

namespace Datalogix\Guardian\Support\Security;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * The hashing work an unknown account skips, done anyway: a timebox shorter than one hash
 * would otherwise tell the accounts that exist apart.
 */
class DummyHash
{
    /**
     * As long as checking the password or the token of an account that exists, or hashing a new token: hashing a value
     * costs what checking one does.
     */
    public static function run(): void
    {
        Hash::make(Str::random(40));
    }
}
