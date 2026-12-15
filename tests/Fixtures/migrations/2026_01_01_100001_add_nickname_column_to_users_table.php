<?php

use Datalogix\Guardian\Support\Database\GuardianColumns;
use Datalogix\Guardian\Support\Database\UserTables;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Support\Facades\Schema;

/**
 * A user column added the way plugins add theirs: to the tables of `guardian.tables.users`,
 * or of the models of the fortresses that use it.
 */
return new class extends Migration
{
    public function up(): void
    {
        $tables = UserTables::of(__FILE__);
        UserTables::ensureExist($tables);

        foreach ($tables as [$connection, $tableName]) {
            $schema = Schema::connection($connection);

            if (! $schema->hasColumn($tableName, 'nickname')) {
                $schema->table($tableName, fn (Blueprint $table): ColumnDefinition => GuardianColumns::mark($table->string('nickname')->nullable()));
            }
        }
    }

    public function down(): void
    {
        foreach (UserTables::of(__FILE__) as [$connection, $tableName]) {
            $schema = Schema::connection($connection);

            if ($schema->hasTable($tableName) && GuardianColumns::marked($schema, $tableName, ['nickname']) !== []) {
                $schema->table($tableName, fn (Blueprint $table) => $table->dropColumn('nickname'));
            }
        }
    }
};
