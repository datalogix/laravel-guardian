<?php

namespace Datalogix\Guardian\Tests\Fixtures;

use Datalogix\Guardian\Contracts\Identifier;
use Datalogix\Guardian\Enums\Concerns\ChecksUniqueIdentifier;

enum RegistrationIdentifier: string implements Identifier
{
    use ChecksUniqueIdentifier;

    case Registration = 'registration';

    public function label(): string
    {
        return 'Registration';
    }

    public function normalize(mixed $value): mixed
    {
        return is_string($value) ? preg_replace('/\D/', '', $value) : $value;
    }

    public function rules(array $extra = []): array
    {
        return ['required', 'string', 'digits:6', ...$extra];
    }

    public function canBeGenerated(): bool
    {
        return false;
    }

    public function field(): array
    {
        return [
            'label' => $this->label(),
            'type' => 'text',
            'inputmode' => 'numeric',
            'autocomplete' => null,
            'placeholder' => '0000-00',
            'mask' => '9999-99',
            'forgotPasswordDescription' => "Enter your registration and we'll send you a password reset link.",
        ];
    }
}
