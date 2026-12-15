<?php

namespace Datalogix\Guardian\Support\Database;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * For a service with a table of its own, on Guardian's connection. Bind the service `scoped`, so the table
 * found is remembered for one request: a long-lived worker still sees one a migration creates later.
 */
trait HasTable
{
    protected bool $isTableAvailable = false;

    abstract public function table(): string;

    public function connectionName(): ?string
    {
        return config('guardian.database_connection');
    }

    protected function query(): Builder
    {
        return DB::connection($this->connectionName())->table($this->table());
    }

    public function isAvailable(): bool
    {
        return $this->isTableAvailable = $this->isTableAvailable || Schema::connection($this->connectionName())->hasTable($this->table());
    }
}
