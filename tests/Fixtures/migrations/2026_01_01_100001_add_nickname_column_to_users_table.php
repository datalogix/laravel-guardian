<?php

use Datalogix\Guardian\Exceptions\UnsupportedAuthGuardException;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\GuardianPluginKit\Support\GuardianColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A user column added the way plugins add theirs: to the tables of `guardian.tables.users`,
 * or of the models of the fortresses that use it.
 */
return new class extends Migration
{
    public function up(): void
    {
        $tables = $this->tables();

        foreach ($tables as [$connection, $tableName, $source]) {
            $schema = Schema::connection($connection);

            if (! $schema->getConnection()->pretending() && ! $schema->hasTable($tableName)) {
                throw new RuntimeException("The [{$tableName}] table of {$source} does not exist.");
            }
        }

        foreach ($tables as [$connection, $tableName]) {
            $schema = Schema::connection($connection);

            if (! $schema->hasColumn($tableName, 'nickname')) {
                $schema->table($tableName, fn (Blueprint $table) => GuardianColumns::mark($table->string('nickname')->nullable()));
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables() as [$connection, $tableName]) {
            $schema = Schema::connection($connection);

            if ($schema->hasTable($tableName) && GuardianColumns::wereAddedByGuardian($schema, $tableName, ['nickname']) !== []) {
                $schema->table($tableName, fn (Blueprint $table) => $table->dropColumn('nickname'));
            }
        }
    }

    /**
     * @return array<int, array{0: string|null, 1: string, 2: string}>
     */
    protected function tables(): array
    {
        $tables = [];

        foreach ($this->entries() as [$entry, $source]) {
            if (is_a($entry, Model::class, true)) {
                $model = new $entry;
                $table = [$model->getConnectionName(), $model->getTable(), $source];
            } else {
                $table = [null, $entry, $source];
            }

            $tables[($table[0] ?? '').'|'.$table[1]] ??= $table;
        }

        return array_values($tables);
    }

    /**
     * @return array<int, array{0: string, 1: string}>
     */
    protected function entries(): array
    {
        $configured = config('guardian.tables.users');

        if ($configured !== null) {
            return array_map(fn (string $entry): array => [$entry, 'guardian.tables.users'], (array) $configured);
        }

        $entries = [];

        foreach (app(FortressRegistry::class)->all() as $fortress) {
            if (! ($fortress->getMigrations()[__FILE__] ?? false)) {
                continue;
            }

            try {
                $model = $fortress->authModelClass();
            } catch (UnsupportedAuthGuardException) {
                continue;
            }

            if (is_a($model, Model::class, true)) {
                $entries[] = [$model, "the model [{$model}] of the [{$fortress->getId()}] fortress"];
            }
        }

        return $entries !== [] ? $entries : [['users', 'the default users table']];
    }
};
