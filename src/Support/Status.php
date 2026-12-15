<?php

namespace Datalogix\Guardian\Support;

use Datalogix\Guardian\Guardian;

class Status
{
    /**
     * Through the front-end of the fortress of the request, or the default one. `$message` is a translation key, which
     * the adapter translates with `$replace`; `$type` is `null`, `success`, `warning` or `danger` (also `error`).
     *
     * @param  array<string, mixed>  $replace
     */
    public static function flash(string $message, ?string $type = null, array $replace = []): void
    {
        Guardian::getCurrentOrDefaultFortress()
            ->getFrameworkAdapter()
            ->flashStatus($message, $type, $replace);
    }
}
