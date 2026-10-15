<?php

namespace Datalogix\Guardian\Commands\Concerns;

use Datalogix\Guardian\Fortress;
use Illuminate\Database\Eloquent\Collection;

/**
 * For commands taking users by their identifier (e-mail, username...), or by their key with `--id`.
 */
trait FindsUsers
{
    /**
     * @param  array<int, string>  $values
     * @return array{0: Collection, 1: array<int, string>} The users found, and the values no user was found for.
     */
    protected function findUsers(Fortress $fortress, array $values): array
    {
        $model = $fortress->authModelClass();
        $column = $this->option('id') ? (new $model)->getKeyName() : $fortress->getIdentifierKey()->value;

        if (! $this->option('id')) {
            $values = array_map(fn (string $value) => $fortress->getIdentifierKey()->normalize($value), $values);
        }

        // With a model shared by fortresses, the users of another are not found here.
        $users = $model::query()->whereIn($column, $values)->get()->filter(fn ($user) => $fortress->canAccess($user))->values();
        $found = $users->map(fn ($user) => (string) $user->getAttribute($column))->all();

        return [$users, array_values(array_diff($values, $found))];
    }

    /**
     * @param  array<int, string>  $missing
     */
    protected function warnMissing(array $missing): int
    {
        if ($missing === []) {
            return static::SUCCESS;
        }

        $this->warn('Users not found: '.implode(', ', $missing));

        return static::FAILURE;
    }
}
