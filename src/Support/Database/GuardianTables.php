<?php

namespace Datalogix\Guardian\Support\Database;

use Datalogix\Guardian\Exceptions\TableConfigurationException;
use Illuminate\Database\Schema\Builder;

class GuardianTables
{
    /**
     * Whether the table is already there, so the migration skips creating it. One missing a column throws:
     * it belongs to something else, and the plugin would fail on it later.
     *
     * @param  list<string>  $columns
     *
     * @throws TableConfigurationException When the table is there without one of the columns.
     */
    public static function isAlreadyCreated(Builder $schema, string $table, array $columns): bool
    {
        if (! $schema->hasTable($table)) {
            return false;
        }

        // Case-insensitive, as Schema::hasColumns() compares them.
        $existing = array_map(strtolower(...), $schema->getColumnListing($table));
        $missing = array_values(array_filter($columns, fn (string $column): bool => ! in_array(strtolower($column), $existing, true)));

        if ($missing !== []) {
            throw TableConfigurationException::missingColumns($table, $missing);
        }

        return true;
    }
}
