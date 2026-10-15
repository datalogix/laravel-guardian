<?php

namespace Datalogix\Guardian\Tests\Fixtures;

use Datalogix\Guardian\Contracts\Identifier;
use Datalogix\Guardian\Enums\Concerns\ChecksUniqueIdentifier;
use Datalogix\Guardian\Enums\IdentifierKey;

/**
 * Takes the value of the e-mail of Guardian.
 */
enum DuplicateEmailIdentifier: string implements Identifier
{
    use ChecksUniqueIdentifier;

    case Email = 'email';

    public function label(): string
    {
        return 'Email';
    }

    public function normalize(mixed $value): mixed
    {
        return $value;
    }

    public function rules(array $extra = []): array
    {
        return $extra;
    }

    public function canBeGenerated(): bool
    {
        return false;
    }

    public function field(): array
    {
        return IdentifierKey::Email->field();
    }
}
