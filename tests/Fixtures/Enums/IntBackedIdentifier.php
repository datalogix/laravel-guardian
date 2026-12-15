<?php

namespace Datalogix\Guardian\Tests\Fixtures\Enums;

use Datalogix\Guardian\Contracts\IdentifierType;

/**
 * Backed by int, which the registry refuses.
 */
enum IntBackedIdentifier: int implements IdentifierType
{
    case One = 1;

    public function label(): string
    {
        return 'One';
    }

    public function normalize(mixed $value): mixed
    {
        return $value;
    }

    public function rules(): array
    {
        return ['required', 'string'];
    }

    public function canBeGenerated(): bool
    {
        return false;
    }

    public function field(): array
    {
        return [
            'type' => 'text',
            'inputmode' => 'text',
            'autocomplete' => null,
            'placeholder' => null,
            'mask' => null,
        ];
    }

    public function forgotPasswordDescription(): string
    {
        return '';
    }
}
