<?php

namespace Datalogix\Guardian\Exceptions;

use Datalogix\Guardian\Exceptions\Concerns\HasRateLimitedMessage;
use Illuminate\Validation\ValidationException;

/**
 * Not final: a plugin's refusal for a password not confirmed recently extends it, so one `catch` of this class and
 * `Guardian::redirectToPasswordConfirmation()` handle those of every plugin.
 */
class PasswordConfirmationException extends ValidationException
{
    use HasRateLimitedMessage;

    public static function invalid(): static
    {
        return static::withMessages([
            'password' => [__('auth.password')],
        ]);
    }

    public static function rateLimited(int $seconds): static
    {
        return static::withRateLimitedMessage('password', $seconds);
    }
}
