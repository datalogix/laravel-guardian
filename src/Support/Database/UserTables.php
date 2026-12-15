<?php

namespace Datalogix\Guardian\Support\Database;

use Datalogix\Guardian\Exceptions\GuardConfigurationException;
use Datalogix\Guardian\Exceptions\TableConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * The users tables a migration adding user columns changes: those of `guardian.tables.users`, or else those of the
 * models of the fortresses that use the migration, or else `users`.
 */
class UserTables
{
    /**
     * The connection, table, where it comes from and its model of each users table the migration at `$migration`
     * (its `__FILE__`) changes: no model for a table given by name, the first for a table several models share.
     *
     * @return array<int, array{0: string|null, 1: string, 2: string, 3: class-string<Model>|null}>
     */
    public static function of(string $migration): array
    {
        $tables = [];

        foreach (static::entries($migration) as [$entry, $source]) {
            if (is_a($entry, Model::class, true)) {
                $model = new $entry;
                $table = [$model->getConnectionName(), $model->getTable(), $source, $entry];
            } else {
                $table = [null, $entry, $source, null];
            }

            $tables[($table[0] ?? config('database.default')).'|'.$table[1]] ??= $table;
        }

        return array_values($tables);
    }

    /**
     * Checked before changing any of them, so a missing one leaves the others as they were.
     *
     * @param  array<int, array{0: string|null, 1: string, 2: string, 3?: class-string<Model>|null}>  $tables
     *
     * @throws TableConfigurationException When one of the tables is missing, naming the first.
     */
    public static function ensureExist(array $tables): void
    {
        foreach ($tables as [$connection, $table, $source]) {
            $schema = Schema::connection($connection);

            // Pretending runs no earlier migration: the users table may not exist yet.
            if (! $schema->getConnection()->pretending() && ! $schema->hasTable($table)) {
                throw TableConfigurationException::missingUsersTable($table, $source);
            }
        }
    }

    /**
     * @return array<int, array{0: string, 1: string}>
     */
    protected static function entries(string $migration): array
    {
        $configured = config('guardian.tables.users');

        if (filled($configured)) {
            return array_map(fn (string $entry): array => [$entry, '`guardian.tables.users`'], (array) $configured);
        }

        $entries = [];
        $migration = Fortress::migrationPath($migration);

        foreach (app(FortressRegistry::class)->all() as $fortress) {
            if (! ($fortress->getMigrations()[$migration] ?? false)) {
                continue;
            }

            // A guard without a model has no users table of its own: booting reports the guard.
            try {
                $model = $fortress->getUserModelClass();
            } catch (GuardConfigurationException) {
                continue;
            }

            if (is_a($model, Model::class, true)) {
                $entries[] = [$model, "the model [{$model}] of the fortress [{$fortress->getId()}]"];
            }
        }

        return $entries !== [] ? $entries : [['users', "Laravel's default"]];
    }
}
