<?php

namespace Datalogix\Guardian\Exceptions;

use Datalogix\Guardian\Exceptions\Concerns\HasRateLimitedMessage;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\ValidationException;

class LoginException extends ValidationException
{
    use HasRateLimitedMessage;

    public static function invalid(): static
    {
        return self::withMessages(['identifier' => [__('auth.failed')]]);
    }

    /**
     * A user the fortress keeps out: `auth.cannot_access` when the application has the line, like the failed login
     * otherwise, so the form doesn't tell whether the account exists.
     * The line is shown only after the right password, so it tells that the password is right: an application
     * defines it only when that is acceptable, as for an account blocked by an administrator.
     */
    public static function cannotAccess(): static
    {
        return self::withMessages(['identifier' => [Lang::has('auth.cannot_access') ? __('auth.cannot_access') : __('auth.failed')]]);
    }

    /**
     * Resetting the password ends the pause: its owner learns how to get in at once.
     */
    public static function accountPaused(int $seconds, bool $canResetPassword): static
    {
        $minutes = self::minutesLeft($seconds);

        return self::withMessages(['identifier' => [$canResetPassword
            ? trans_choice('Too many failed attempts on this account. Please try again in :minutes minute, or reset your password to log in now.|Too many failed attempts on this account. Please try again in :minutes minutes, or reset your password to log in now.', $minutes, ['minutes' => $minutes])
            : trans_choice('Too many failed attempts on this account. Please try again in :minutes minute.|Too many failed attempts on this account. Please try again in :minutes minutes.', $minutes, ['minutes' => $minutes])]]);
    }

    public static function rateLimited(int $seconds): static
    {
        return self::withRateLimitedMessage('identifier', $seconds, 'auth.throttle');
    }
}
