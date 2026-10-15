<?php

namespace Datalogix\Guardian\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Where an action came from. On the console and in queue workers, Laravel makes up a request
 * from 127.0.0.1 with the "Symfony" browser: those actions have no IP address or device.
 */
class RequestOrigin
{
    public const CONSOLE_ATTRIBUTE = 'guardian.console';

    public const USER_AGENT_LIMIT = 500;

    public static function markAsConsole(Request $request): void
    {
        $request->attributes->set(static::CONSOLE_ATTRIBUTE, true);
    }

    public static function isConsole(): bool
    {
        return (bool) request()->attributes->get(static::CONSOLE_ATTRIBUTE, false);
    }

    public static function ip(): ?string
    {
        return static::isConsole() ? null : request()->ip();
    }

    /**
     * Cut to 500 characters: the client sends what it likes, and it is stored with each session and event.
     */
    public static function userAgent(): ?string
    {
        $userAgent = static::isConsole() ? null : request()->userAgent();

        return Str::limit((string) $userAgent, static::USER_AGENT_LIMIT, '') ?: null;
    }
}
