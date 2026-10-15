<?php

namespace Datalogix\Guardian\Response;

use Datalogix\Guardian\Guardian;

class Notifier
{
    /**
     * The message is a translation key: the framework adapter translates it.
     */
    public static function notify(string $message, ?string $type = null, array $replace = []): void
    {
        Guardian::getCurrentOrDefaultFortress()
            ->getFrameworkAdapter()
            ->notify($message, $type, $replace);
    }
}
