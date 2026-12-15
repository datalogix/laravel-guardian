<?php

namespace Datalogix\Guardian\Tests\Fixtures\Enums;

use Datalogix\Guardian\Contracts\IdentifierType;

/**
 * Masks made only of the letter (`a`) or the any-character (`*`) token, with no digit token.
 */
enum TokenMaskIdentifier: string implements IdentifierType
{
    case Letters = 'letters';
    case Anything = 'anything';

    public function label(): string
    {
        return 'Code';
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
            'mask' => match ($this) {
                self::Letters => 'aaa-aaa',
                self::Anything => '***',
            },
        ];
    }

    public function forgotPasswordDescription(): string
    {
        return "Enter your code and we'll send you a password reset link.";
    }
}
