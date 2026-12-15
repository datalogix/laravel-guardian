<?php

namespace Datalogix\Guardian\Enums;

use Datalogix\Guardian\Contracts\IdentifierType;
use Illuminate\Support\Str;

enum Identifier: string implements IdentifierType
{
    case Email = 'email';
    case LoginName = 'login';
    case Username = 'username';

    public function label(): string
    {
        return match ($this) {
            self::Email => __('Email'),
            self::LoginName => __('Login'),
            self::Username => __('Username'),
        };
    }

    public function normalize(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return Str::lower(Str::trim($value));
    }

    public function rules(): array
    {
        return match ($this) {
            self::Email => ['required', 'string', 'email', 'max:255'],
            self::LoginName => ['required', 'string', 'min:5', 'max:255'],
            // No "lowercase" rule: the value is normalized to lower case. ASCII only, so no look-alike letter of another
            // alphabet passes for another user's name.
            self::Username => ['required', 'string', 'min:5', 'max:20', 'alpha_num:ascii'],
        };
    }

    /**
     * An e-mail must reach the user, so it is never made up.
     */
    public function canBeGenerated(): bool
    {
        return $this !== self::Email;
    }

    public function field(): array
    {
        $isEmail = $this === self::Email;

        return [
            'type' => $isEmail ? 'email' : 'text',
            'inputmode' => $isEmail ? 'email' : 'text',
            'autocomplete' => 'username',
            'placeholder' => $isEmail ? 'email@example.com' : null,
            'mask' => null,
        ];
    }

    public function forgotPasswordDescription(): string
    {
        return match ($this) {
            self::Email => __("Enter your email address and we'll send you a password reset link."),
            self::LoginName => __("Enter your login and we'll send you a password reset link."),
            self::Username => __("Enter your username and we'll send you a password reset link."),
        };
    }
}
