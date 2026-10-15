<?php

namespace Datalogix\Guardian\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Reads a column the table of the user may not have, like one a plugin adds where it is not used.
 * A model that prevents accessing missing attributes (`Model::shouldBeStrict()`) would throw otherwise.
 */
class UserAttributes
{
    public static function has(Model $user, string $key): bool
    {
        return array_key_exists($key, $user->getAttributes())
            || $user->hasGetMutator($key)
            || $user->hasAttributeGetMutator($key);
    }

    public static function get(Model $user, string $key): mixed
    {
        return static::has($user, $key) ? $user->getAttribute($key) : null;
    }

    /**
     * An address to e-mail: from the model's own routing, or its `email` column when it has one.
     */
    public static function canReceiveMail(Model $user): bool
    {
        if (! method_exists($user, 'notify')) {
            return false;
        }

        if (! method_exists($user, 'routeNotificationForMail') && ! static::has($user, 'email')) {
            return false;
        }

        return filled($user->routeNotificationFor('mail'));
    }

    /**
     * Where the model keeps its password: `getAuthPasswordName()` renames it from `password`.
     *
     * @param  Model|class-string<Model>  $user
     */
    public static function passwordColumn(Model|string $user): string
    {
        $user = is_string($user) ? new $user : $user;

        return method_exists($user, 'getAuthPasswordName') ? $user->getAuthPasswordName() : 'password';
    }
}
