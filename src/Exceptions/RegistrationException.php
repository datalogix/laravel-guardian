<?php

namespace Datalogix\Guardian\Exceptions;

use Datalogix\Guardian\Exceptions\Concerns\HasRateLimitedMessage;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\ValidationException;

class RegistrationException extends ValidationException
{
    use HasRateLimitedMessage;

    public static function rateLimited(int $seconds): static
    {
        return self::withRateLimitedMessage('identifier', $seconds);
    }

    /**
     * `$field` is `identifier`, or `email` when the identifier is another column, like a username: the form then
     * has a field for each.
     */
    public static function alreadyTaken(string $field, string $attribute): static
    {
        return self::withMessages([
            $field => [__('validation.unique', ['attribute' => $attribute])],
        ]);
    }

    /**
     * A user the fortress keeps out: `auth.cannot_access` when the application has the line, or else the message of a
     * registration that failed, as no credentials were wrong.
     */
    public static function cannotAccess(): static
    {
        return Lang::has('auth.cannot_access')
            ? self::withMessages(['identifier' => [__('auth.cannot_access')]])
            : self::unableToRegister();
    }

    public static function unableToRegister(): static
    {
        return self::withMessages(['identifier' => [__('We could not create your account. Please try again later.')]]);
    }
}
