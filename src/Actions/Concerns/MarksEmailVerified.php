<?php

namespace Datalogix\Guardian\Actions\Concerns;

use Datalogix\Guardian\Support\Database\UserAttributes;
use Illuminate\Auth\Events\Verified;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

trait MarksEmailVerified
{
    /**
     * Only the columns found: a worker that started before a migration ran must look again.
     *
     * @var array<string, true>
     */
    protected static array $foundModelColumns = [];

    protected function hasEmailVerifiedColumn(string $modelClass): bool
    {
        return $this->hasModelColumn($modelClass, 'email_verified_at');
    }

    /**
     * Marks the e-mail verified, dispatching `Verified` only when it wasn't yet, as Laravel's own verification does. A
     * model without `MustVerifyEmail` keeps it in its column too, when it has one, which linking an existing account
     * reads.
     */
    protected function markEmailVerified(Model $user): void
    {
        if ($user instanceof MustVerifyEmail) {
            if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
                event(new Verified($user));
            }

            return;
        }

        if ($this->hasEmailVerifiedColumn($user::class) && blank(UserAttributes::get($user, 'email_verified_at'))) {
            $user->forceFill(['email_verified_at' => now()])->save();

            event(new Verified($user)); // @phpstan-ignore argument.type
        }
    }

    protected function hasModelColumn(string $modelClass, string $column): bool
    {
        $cacheKey = $modelClass.'|'.$column;

        if (isset(static::$foundModelColumns[$cacheKey])) {
            return true;
        }

        $model = new $modelClass;

        $exists = Schema::connection($model->getConnectionName())->hasColumn($model->getTable(), $column);

        if ($exists) {
            static::$foundModelColumns[$cacheKey] = true;
        }

        return $exists;
    }
}
