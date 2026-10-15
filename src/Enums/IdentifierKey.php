<?php

namespace Datalogix\Guardian\Enums;

use Datalogix\Guardian\Contracts\Identifier;
use Datalogix\Guardian\Enums\Concerns\ChecksUniqueIdentifier;
use Illuminate\Support\Str;

enum IdentifierKey: string implements Identifier
{
    use ChecksUniqueIdentifier;

    case Email = 'email';
    case Login = 'login';
    case Username = 'username';

    public function label(): string
    {
        return __(match ($this) {
            self::Email => 'Email',
            self::Login => 'Login',
            self::Username => 'Username',
        });
    }

    public function normalize(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return match ($this) {
            self::Email, self::Username => Str::lower(trim($value)),
            self::Login => trim($value),
        };
    }

    public function rules(array $extra = []): array
    {
        return match ($this) {
            self::Email => ['required', 'string', 'email', 'max:255', ...$extra],
            self::Login => ['required', 'string', 'min:5', 'max:255', ...$extra],
            // No "lowercase" rule: the value is normalized to lower case.
            self::Username => ['required', 'string', 'min:5', 'max:20', 'alpha_num', ...$extra],
        };
    }

    /**
     * An e-mail is the one of the user.
     */
    public function canBeGenerated(): bool
    {
        return $this !== self::Email;
    }

    public function field(): array
    {
        return [
            'label' => $this->label(),
            'type' => $this === self::Email ? 'email' : 'text',
            'inputmode' => $this === self::Email ? 'email' : 'text',
            'autocomplete' => 'username',
            'placeholder' => $this === self::Email ? 'email@example.com' : null,
            'mask' => null,
            'forgotPasswordDescription' => __(match ($this) {
                self::Email => "Enter your email address and we'll send you a password reset link.",
                self::Login => "Enter your login and we'll send you a password reset link.",
                self::Username => "Enter your username and we'll send you a password reset link.",
            }),
        ];
    }
}
