<?php

namespace Datalogix\Guardian\Support\Requests;

/**
 * A readable name for the browser and system of a user agent, like "Chrome on Windows".
 */
class DeviceName
{
    /**
     * Checked in order: most browsers also name the ones they are based on.
     */
    protected const BROWSERS = [
        'Edg/' => 'Edge',
        'EdgA/' => 'Edge',
        'EdgiOS/' => 'Edge',
        'OPR/' => 'Opera',
        'SamsungBrowser/' => 'Samsung Internet',
        'CriOS/' => 'Chrome',
        'Chrome/' => 'Chrome',
        'FxiOS/' => 'Firefox',
        'Firefox/' => 'Firefox',
        'Safari/' => 'Safari',
    ];

    /**
     * Checked in order: iOS says it is "like Mac OS X", and Android runs on Linux.
     */
    protected const PLATFORMS = [
        'iPhone' => 'iOS',
        'iPad' => 'iPadOS',
        'Android' => 'Android',
        'Windows' => 'Windows',
        'CrOS' => 'ChromeOS',
        'Macintosh' => 'macOS',
        'Linux' => 'Linux',
    ];

    public static function fromUserAgent(?string $userAgent): ?string
    {
        return static::name($userAgent, translate: true);
    }

    /**
     * Untranslated, for a name that is stored and shown later in any language.
     */
    public static function storableFromUserAgent(?string $userAgent): ?string
    {
        return static::name($userAgent, translate: false);
    }

    protected static function name(?string $userAgent, bool $translate): ?string
    {
        if (blank($userAgent)) {
            return null;
        }

        $browser = static::findFirst($userAgent, static::BROWSERS);
        $platform = static::findFirst($userAgent, static::PLATFORMS);

        if ($browser !== null && $platform !== null) {
            $replace = ['browser' => $browser, 'platform' => $platform];

            return $translate ? __(':browser on :platform', $replace) : "{$browser} on {$platform}";
        }

        return $browser ?? $platform;
    }

    /**
     * @param  array<string, string>  $names  Needle => name.
     */
    protected static function findFirst(string $userAgent, array $names): ?string
    {
        foreach ($names as $needle => $name) {
            if (str_contains($userAgent, $needle)) {
                return $name;
            }
        }

        return null;
    }
}
