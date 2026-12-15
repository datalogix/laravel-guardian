<?php

namespace Datalogix\Guardian\Concerns;

use Closure;
use Illuminate\Support\Facades\DB;

trait HasDatabaseTransactions
{
    /**
     * @var bool|(Closure(static): bool)
     */
    protected bool|Closure $databaseTransactionsCondition = true;

    /**
     * @param  bool|(Closure(static): bool)  $when  A closure is read on each transaction.
     */
    public function databaseTransactions(bool|Closure $when = true): static
    {
        $this->databaseTransactionsCondition = $when;

        return $this;
    }

    protected function usesDatabaseTransactions(): bool
    {
        return (bool) value($this->databaseTransactionsCondition, $this);
    }

    /**
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function wrapInDatabaseTransaction(Closure $callback): mixed
    {
        if (! $this->usesDatabaseTransactions()) {
            return $callback();
        }

        $modelClass = $this->findUserModelClass();

        // A guard without a provider has no model: its users are on the default connection.
        $usersConnection = $modelClass ? (new $modelClass)->getConnectionName() : null;

        $usersConnection ??= config('database.default');
        $guardianConnection = config('guardian.database_connection') ?? config('database.default');

        // The tables of the plugins may live on a connection of their own: a failure rolls both back.
        // Not one transaction across them: a crash between the two commits can still split them.
        return $usersConnection === $guardianConnection
            ? DB::connection($usersConnection)->transaction($callback)
            : DB::connection($usersConnection)->transaction(fn () => DB::connection($guardianConnection)->transaction($callback));
    }
}
