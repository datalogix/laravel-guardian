<?php

namespace Datalogix\Guardian\Actions\Concerns;

use Datalogix\Guardian\Support\UserAttributes;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

trait HasModelColumns
{
    /**
     * Only the columns found: a worker that started before a migration ran must look again.
     */
    protected static array $modelColumnCache = [];

    protected function hasEmailVerifiedColumn(string $modelClass): bool
    {
        return $this->hasModelColumn($modelClass, 'email_verified_at');
    }

    /**
     * Like a provider's verified e-mail: a model without `MustVerifyEmail` keeps it in its column too,
     * which linking an existing account reads.
     */
    protected function markEmailVerified(Model $user): void
    {
        if ($user instanceof MustVerifyEmail) {
            $user->hasVerifiedEmail() || $user->markEmailAsVerified();

            return;
        }

        if ($this->hasEmailVerifiedColumn($user::class) && blank(UserAttributes::get($user, 'email_verified_at'))) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }
    }

    protected function hasModelColumn(string $modelClass, string $column): bool
    {
        $cacheKey = $modelClass.'|'.$column;

        if (isset(static::$modelColumnCache[$cacheKey])) {
            return true;
        }

        $model = new $modelClass;

        $exists = Schema::connection($model->getConnectionName())->hasColumn($model->getTable(), $column);

        if ($exists) {
            static::$modelColumnCache[$cacheKey] = true;
        }

        return $exists;
    }
}
