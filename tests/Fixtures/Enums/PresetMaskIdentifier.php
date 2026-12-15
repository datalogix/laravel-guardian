<?php

namespace Datalogix\Guardian\Tests\Fixtures\Enums;

use Datalogix\Guardian\Contracts\IdentifierType;

/**
 * Gives the name of a tallkit preset as its mask, not a template.
 */
enum PresetMaskIdentifier: string implements IdentifierType
{
    case Cnpj = 'cnpj';

    public function label(): string
    {
        return 'CNPJ';
    }

    public function normalize(mixed $value): mixed
    {
        return is_string($value) ? preg_replace('/\D/', '', $value) : $value;
    }

    public function rules(): array
    {
        return ['required', 'string', 'digits:14'];
    }

    public function canBeGenerated(): bool
    {
        return false;
    }

    public function field(): array
    {
        return [
            'type' => 'text',
            'inputmode' => 'numeric',
            'autocomplete' => null,
            'placeholder' => '00.000.000/0000-00',
            'mask' => 'cnpj',
        ];
    }

    public function forgotPasswordDescription(): string
    {
        return "Enter your CNPJ and we'll send you a password reset link.";
    }
}
