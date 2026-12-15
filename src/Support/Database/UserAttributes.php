<?php

namespace Datalogix\Guardian\Support\Database;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Reads the columns of a user the table may not have, like one a plugin adds where it is not used (a model with
 * `Model::shouldBeStrict()` would throw otherwise), and checks a value against them.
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
     * Some user has the value, a soft-deleted one too: the unique index of the column counts it. The user being
     * changed counts as well, so it suits a new value, not one a user keeps.
     *
     * @param  class-string<Model>  $modelClass
     */
    public static function isTaken(string $modelClass, string $column, mixed $value): bool
    {
        return $modelClass::query()->withoutGlobalScope(SoftDeletingScope::class)->where($column, $value)->exists();
    }

    /**
     * Notifiable, with an address to e-mail: from the model's own routing, or its `email` column when it has one.
     */
    public static function canReceiveMail(Model $user): bool
    {
        if (! method_exists($user, 'notify') || ! method_exists($user, 'routeNotificationFor')) {
            return false;
        }

        if (! method_exists($user, 'routeNotificationForMail') && ! static::has($user, 'email')) {
            return false;
        }

        return filled($user->routeNotificationFor('mail'));
    }

    /**
     * What tells the user apart in keys kept elsewhere, like a rate limit or the known devices of a plugin: its auth
     * identifier, which a model may take from another column than its primary key, or else the key.
     */
    public static function keyOf(Authenticatable|Model $user): string
    {
        return (string) ($user instanceof Authenticatable ? $user->getAuthIdentifier() : $user->getKey());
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
