<?php

namespace Datalogix\Guardian\Exceptions;

use Datalogix\Guardian\Exceptions\Concerns\HasRateLimitedMessage;
use Illuminate\Validation\ValidationException;

/**
 * Not final: a plugin changing the password extends it for its own errors, so one `catch` of this class takes them all.
 */
class PasswordChangeException extends ValidationException
{
    use HasRateLimitedMessage;

    public static function samePassword(): static
    {
        return static::withMessages([
            'password' => [__('The new password must be different from the current one.')],
        ]);
    }

    /**
     * Under `$field`, like `current_password` for a form asking the current password before the new one.
     */
    public static function rateLimited(int $seconds, string $field = 'password'): static
    {
        return static::withRateLimitedMessage($field, $seconds);
    }
}
