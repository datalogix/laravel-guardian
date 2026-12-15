<?php

namespace Datalogix\Guardian\Support;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

/**
 * Who sends the e-mail verifying the address of a new user: Laravel's listener or Guardian.
 */
class VerificationEmail
{
    /**
     * Whether Laravel's `SendEmailVerificationNotification`, or a subclass, listens to `Registered`: it then e-mails
     * new users in place of Guardian. Only a listener given as a class or an instance is seen, not a closure doing the
     * same.
     */
    public static function isSentByLaravel(): bool
    {
        return collect(Event::getRawListeners()[Registered::class] ?? [])->contains(
            fn (mixed $listener): bool => match (true) {
                is_string($listener) => is_a(Str::before($listener, '@'), SendEmailVerificationNotification::class, true),
                // The class or an instance of it, as Event::listen() takes either.
                is_array($listener) => is_a($listener[0] ?? null, SendEmailVerificationNotification::class, true),
                default => false,
            }
        );
    }
}
