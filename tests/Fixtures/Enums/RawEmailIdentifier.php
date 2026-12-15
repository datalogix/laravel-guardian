<?php

namespace Datalogix\Guardian\Tests\Fixtures\Enums;

use Datalogix\Guardian\Contracts\IdentifierType;
use Datalogix\Guardian\Enums\Identifier;

/**
 * Takes the value of Guardian's e-mail, without normalizing it: registering it is refused, and set directly on a
 * fortress it keeps the case of what is typed.
 */
enum RawEmailIdentifier: string implements IdentifierType
{
    case Email = 'email';

    public function label(): string
    {
        return 'Email';
    }

    public function normalize(mixed $value): mixed
    {
        return $value;
    }

    public function rules(): array
    {
        return [];
    }

    public function canBeGenerated(): bool
    {
        return false;
    }

    public function field(): array
    {
        return Identifier::Email->field();
    }

    public function forgotPasswordDescription(): string
    {
        return Identifier::Email->forgotPasswordDescription();
    }
}
