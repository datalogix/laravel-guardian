<?php

namespace Datalogix\Guardian\Tests\Fixtures\Users;

use Datalogix\Guardian\Testing\Fixtures\User;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;

/**
 * Reads its e-mail and login in upper case, like ones stored so and found by a case-insensitive collation (MySQL).
 */
class UppercaseIdentifierUser extends User
{
    protected function email(): Attribute
    {
        return Attribute::get(fn (string $value) => Str::upper($value));
    }

    protected function login(): Attribute
    {
        return Attribute::get(fn (?string $value) => $value === null ? null : Str::upper($value));
    }
}
