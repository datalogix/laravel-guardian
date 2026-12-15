<?php

namespace Datalogix\Guardian\Testing\Fixtures\Enums;

use Datalogix\Guardian\Contracts\IdentifierType;

/**
 * An identifier of a plugin, kept in the `cpf` column of the test users table: it can't be made up, so a user
 * registering with a social account is asked for it.
 */
enum CpfIdentifier: string implements IdentifierType
{
    case Cpf = 'cpf';

    public function label(): string
    {
        return 'CPF';
    }

    public function normalize(mixed $value): mixed
    {
        return is_string($value) ? (string) preg_replace('/\D/', '', $value) : $value;
    }

    public function rules(): array
    {
        return ['required', 'string', 'regex:/^\d{3}\.?\d{3}\.?\d{3}-?\d{2}$/'];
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
            'placeholder' => '000.000.000-00',
            'mask' => '999.999.999-99',
        ];
    }

    public function forgotPasswordDescription(): string
    {
        return "Enter your CPF and we'll send you a password reset link.";
    }
}
