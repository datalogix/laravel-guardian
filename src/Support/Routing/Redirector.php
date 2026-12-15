<?php

namespace Datalogix\Guardian\Support\Routing;

use Datalogix\Guardian\Guardian;

class Redirector
{
    /**
     * `navigate: false` loads the whole page: no `wire:navigate` with Livewire, and with Inertia an
     * `Inertia::location()`.
     */
    public static function redirect(?string $url = null, bool $intended = false, bool $navigate = true): mixed
    {
        return Guardian::getCurrentOrDefaultFortress()
            ->getFrameworkAdapter()
            ->redirect($url ?? Guardian::getHomeUrl(), $intended, $navigate);
    }

    public static function redirectIntended(?string $url = null, bool $navigate = true): mixed
    {
        return self::redirect(url: $url, intended: true, navigate: $navigate);
    }

    /**
     * Where users log in (`getLoginUrl()`), or home when the fortress has none.
     */
    public static function redirectToLogin(bool $intended = false, bool $navigate = true): mixed
    {
        return self::redirect(Guardian::getLoginUrl(), intended: $intended, navigate: $navigate);
    }
}
