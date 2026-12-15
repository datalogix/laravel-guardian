<?php

namespace Datalogix\Guardian\Support\Database;

use Illuminate\Database\Schema\Builder;
use Illuminate\Database\Schema\ColumnDefinition;

/**
 * The columns Guardian's migrations add to tables of the application, told apart by their comment:
 * a rollback must not drop one the application already had, like one another package added.
 */
class GuardianColumns
{
    public const COMMENT = 'Added by Guardian.';

    public static function mark(ColumnDefinition $column): ColumnDefinition
    {
        return $column->comment(static::COMMENT);
    }

    /**
     * Those of `$columns` the table has with Guardian's comment, the ones a rollback drops. Laravel writes no column
     * comments on SQLite and SQL Server: there, none is taken as Guardian's, as a rollback dropping a column the
     * application already had would lose its data. The columns are left behind instead.
     *
     * @param  list<string>  $columns
     * @return list<string>
     */
    public static function marked(Builder $schema, string $table, array $columns): array
    {
        if (in_array($schema->getConnection()->getDriverName(), ['sqlite', 'sqlsrv'], true)) {
            return [];
        }

        $existing = collect($schema->getColumns($table))->keyBy('name');

        return array_values(array_filter($columns, fn (string $column): bool => $existing->has($column)
            && $existing[$column]['comment'] === static::COMMENT));
    }
}
