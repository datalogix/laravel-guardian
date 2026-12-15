<?php

namespace Datalogix\Guardian\Exceptions;

use Datalogix\Guardian\Exceptions\Concerns\HasRateLimitedMessage;
use Illuminate\Validation\ValidationException;

class PasswordResetException extends ValidationException
{
    use HasRateLimitedMessage;

    /**
     * A status of Laravel's password broker, like `passwords.token`, shown translated: an unknown user gets
     * `INVALID_TOKEN` unless the fortress reveals accounts, as the `publicStatus()` of the `ResetPassword` action does.
     */
    public static function forStatus(string $status): static
    {
        return self::withMessages([
            'identifier' => [__($status)],
        ]);
    }

    public static function rateLimited(int $seconds): static
    {
        return self::withRateLimitedMessage('identifier', $seconds);
    }
}
