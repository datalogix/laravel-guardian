<?php

namespace Datalogix\Guardian\Tests\Fixtures\Enums;

use Datalogix\Guardian\Contracts\IdentifierType;

/**
 * Kept in a column named `identifier`, like the field of the forms.
 */
enum IdentifierColumnIdentifier: string implements IdentifierType
{
    case Identifier = 'identifier';

    public function label(): string
    {
        return 'Identifier';
    }

    public function normalize(mixed $value): mixed
    {
        return is_string($value) ? trim($value) : $value;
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
            'inputmode' => null,
            'autocomplete' => 'username',
            'placeholder' => null,
            'mask' => null,
        ];
    }

    public function forgotPasswordDescription(): string
    {
        return "Enter your identifier and we'll send you a password reset link.";
    }
}
