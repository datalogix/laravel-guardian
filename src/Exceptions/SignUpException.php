<?php

namespace Datalogix\Guardian\Exceptions;

use Datalogix\Guardian\Exceptions\Concerns\HasRateLimitedMessage;
use Illuminate\Validation\ValidationException;

class SignUpException extends ValidationException
{
    use HasRateLimitedMessage;

    public static function rateLimited(int $seconds): static
    {
        return static::rateLimitedMessage('login', $seconds);
    }

    public static function cannotAccess(): static
    {
        return static::withMessages(['login' => [__('auth.failed')]]);
    }

    /**
     * Under `email` for the e-mail when the login is another field, like a username: the form has one for each.
     */
    public static function alreadyTaken(string $field, string $attribute): static
    {
        return static::withMessages([
            $field => [__('validation.unique', ['attribute' => $attribute])],
        ]);
    }

    public static function unableToRegister(): static
    {
        return static::withMessages(['login' => [__('We could not create your account. Please try again later.')]]);
    }
}
