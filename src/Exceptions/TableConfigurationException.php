<?php

namespace Datalogix\Guardian\Exceptions;

class TableConfigurationException extends ConfigurationException
{
    /**
     * @param  array<int, string>  $columns
     */
    public static function missingColumns(string $table, array $columns): self
    {
        $list = self::listOf($columns);

        return new self(
            "A [{$table}] table already exists but is missing the columns {$list} Guardian expects. "
            .'Rename or drop the pre-existing table so this migration can create its own.'
        );
    }

    public static function missingUsersTable(string $table, string $source): self
    {
        return new self("The users table [{$table}], of {$source}, does not exist: create it before running this migration, or point `guardian.tables.users` to the right one.");
    }
}
