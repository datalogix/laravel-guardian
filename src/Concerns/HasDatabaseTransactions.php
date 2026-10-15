<?php

namespace Datalogix\Guardian\Concerns;

use Closure;
use Datalogix\Guardian\Exceptions\UnsupportedAuthGuardException;
use Illuminate\Support\Facades\DB;

trait HasDatabaseTransactions
{
    protected bool|Closure $hasDatabaseTransactions = true;

    public function databaseTransactions(bool|Closure $condition = true): static
    {
        $this->hasDatabaseTransactions = $condition;

        return $this;
    }

    public function hasDatabaseTransactions(): bool
    {
        return (bool) value($this->hasDatabaseTransactions);
    }

    public function wrapInDatabaseTransaction(Closure $callback): mixed
    {
        if (! $this->hasDatabaseTransactions()) {
            return $callback();
        }

        try {
            $users = (new ($this->authModelClass()))->getConnectionName();
        } catch (UnsupportedAuthGuardException) {
            // A guard without a provider has no model: its users are on the default connection.
            $users = null;
        }

        $users ??= config('database.default');
        $guardian = config('guardian.database_connection') ?? config('database.default');

        // The tables of the plugins may live on a connection of their own: a failure rolls both back.
        // Not one transaction across them: a crash between the two commits can still split them.
        return $users === $guardian
            ? DB::connection($users)->transaction($callback)
            : DB::connection($users)->transaction(fn () => DB::connection($guardian)->transaction($callback));
    }
}
