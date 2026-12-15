<?php

namespace Datalogix\Guardian\Support\Database;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * The type the tables of the plugins keep for a user: its morph alias, so renaming the model
 * behind the alias keeps its rows. Rows kept before the alias still hold the class name.
 */
class AuthenticatableType
{
    public static function of(object|string $user): string
    {
        if (is_string($user)) {
            return is_a($user, Model::class, true) ? (new $user)->getMorphClass() : $user;
        }

        return $user instanceof Model ? $user->getMorphClass() : $user::class;
    }

    /**
     * The type, then the class name, to find rows kept before the alias; `$user` may be a model, a class or an alias.
     *
     * @return list<string>
     */
    public static function candidates(object|string $user): array
    {
        return array_values(array_unique([static::of($user), is_string($user) ? static::modelClass($user) : $user::class]));
    }

    public static function modelClass(string $type): string
    {
        return Relation::getMorphedModel($type) ?? $type;
    }
}
