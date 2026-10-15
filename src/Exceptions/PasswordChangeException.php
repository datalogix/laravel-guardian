<?php

namespace Datalogix\Guardian\Exceptions;

use Datalogix\Guardian\Exceptions\Concerns\HasRateLimitedMessage;
use Illuminate\Validation\ValidationException;

class PasswordChangeException extends ValidationException
{
    use HasRateLimitedMessage;

    public static function invalidCurrentPassword(): static
    {
        return static::withMessages([
            'current_password' => [__('The current password is incorrect.')],
        ]);
    }

    public static function samePassword(): static
    {
        return static::withMessages([
            'password' => [__('The new password must be different from the current one.')],
        ]);
    }

    public static function rateLimited(int $seconds, string $field = 'password'): static
    {
        return static::rateLimitedMessage($field, $seconds);
    }
}
