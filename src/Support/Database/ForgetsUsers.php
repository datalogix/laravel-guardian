<?php

namespace Datalogix\Guardian\Support\Database;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;

/**
 * For a table keeping users in `authenticatable_type` and `authenticatable_id`, with the `isAvailable()` and
 * `query()` of `HasTable`.
 */
trait ForgetsUsers
{
    abstract public function isAvailable(): bool;

    abstract protected function query(): Builder;

    /**
     * Deletes every row of `$user` and returns how many, 0 without the table. Rows kept before the morph alias too,
     * and by the key or the auth identifier, which a model may rename: forgetting a user must leave none behind.
     */
    public function forget(Model $user): int
    {
        if (! $this->isAvailable()) {
            return 0;
        }

        $ids = [(string) $user->getKey()];

        if ($user instanceof Authenticatable) {
            $ids[] = (string) $user->getAuthIdentifier();
        }

        return $this->query()
            ->whereIn('authenticatable_type', AuthenticatableType::candidates($user))
            ->whereIn('authenticatable_id', array_unique($ids))
            ->delete();
    }
}
