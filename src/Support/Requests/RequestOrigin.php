<?php

namespace Datalogix\Guardian\Support\Requests;

use Illuminate\Http\Request;

/**
 * Where an action came from. On the console and in queue workers, Laravel makes up a request
 * from 127.0.0.1 with the "Symfony" browser: those actions have no IP address or device.
 */
class RequestOrigin
{
    public const CONSOLE_ATTRIBUTE = 'guardian.console';

    public const MAX_USER_AGENT_LENGTH = 500;

    /**
     * Called by the service provider, for the request Laravel makes up on the console.
     */
    public static function markAsConsole(Request $request): void
    {
        $request->attributes->set(static::CONSOLE_ATTRIBUTE, true);
    }

    protected static function isConsole(): bool
    {
        return (bool) request()->attributes->get(static::CONSOLE_ATTRIBUTE, false);
    }

    public static function ip(): ?string
    {
        return static::isConsole() ? null : request()->ip();
    }

    /**
     * Cut to `MAX_USER_AGENT_LENGTH` characters: the client sends what it likes, and it is stored with each session
     * and event.
     */
    public static function userAgent(): ?string
    {
        return static::clean(static::isConsole() ? null : request()->userAgent(), static::MAX_USER_AGENT_LENGTH);
    }

    /**
     * What the client sends may not be valid UTF-8, which a queued event or a database would refuse. Cut to
     * `$maxLength` characters; `null` when nothing is left.
     */
    public static function clean(?string $value, int $maxLength): ?string
    {
        $value = mb_scrub((string) $value, 'UTF-8');

        // Counted in characters, as the column is: a display width would count a CJK character twice.
        if (mb_strlen($value, 'UTF-8') > $maxLength) {
            $value = rtrim(mb_substr($value, 0, $maxLength, 'UTF-8'));
        }

        return $value === '' ? null : $value;
    }
}
