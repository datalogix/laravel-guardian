<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Exceptions\TableConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Support\Database\UserTables;
use Datalogix\Guardian\Testing\Fixtures\Admin;
use Datalogix\Guardian\Testing\Fixtures\OtherConnectionAdmin;
use Datalogix\Guardian\Testing\Fixtures\User;
use Datalogix\Guardian\Tests\Concerns\UsesNicknameMigration;
use Datalogix\Guardian\Tests\Fixtures\Users\DefaultConnectionUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(UsesNicknameMigration::class);

// With a user column added the way plugins add theirs. No fortress uses it, so it goes on Laravel's default users
// table, as when it ran before the fortresses were registered.
beforeEach(function () {
    $this->runMigration($this->nicknameMigration());
});

function migrateNickname(string $direction): void
{
    (require test()->nicknameMigration())->{$direction}();
}

function expectNicknameMigrated(bool $migrated): void
{
    expect(Schema::hasColumn('users', 'nickname'))->toBe($migrated, 'users.nickname');
}

/**
 * As before the migration ran, for the tests of where it puts the column.
 */
function withoutNicknameColumn(): void
{
    Schema::table('users', fn ($table) => $table->dropColumn('nickname'));
}

function usersOfTheAdminModel(): void
{
    config(['auth.providers.admins' => ['driver' => 'eloquent', 'model' => Admin::class]]);
    config(['auth.guards.admin' => ['driver' => 'session', 'provider' => 'admins']]);
}

function useMigrationFortresses(Fortress ...$fortresses): void
{
    $registry = new FortressRegistry;

    foreach ($fortresses as $fortress) {
        $registry->register($fortress);
    }

    app()->instance(FortressRegistry::class, $registry);
    config(['guardian.tables.users' => null]);
}

test('rolling back drops only the marked columns', function () {
    expectNicknameMigrated(true);

    migrateNickname('down');

    expectNicknameMigrated(! $this->dropsColumnsOnRollback());
    expect(Schema::hasColumns('users', ['id', 'name', 'email', 'password']))->toBeTrue();
});

test('they run again after a rollback', function () {
    migrateNickname('down');
    migrateNickname('up');

    expectNicknameMigrated(true);
    $this->createUser(['nickname' => 'Jay']);
});

test('running them twice changes nothing', function () {
    $columns = Schema::getColumnListing('users');

    migrateNickname('up');

    expect(Schema::getColumnListing('users'))->toBe($columns);
});

test('a user column goes on every configured users table', function () {
    Schema::create('admins', fn ($table) => $table->id());
    config(['guardian.tables.users' => ['users', 'admins']]);

    $migration = require $this->nicknameMigration();
    $migration->down();
    $migration->up();

    expect(Schema::hasColumn('users', 'nickname'))->toBeTrue();
    expect(Schema::hasColumn('admins', 'nickname'))->toBeTrue();

    $migration->down();

    expect(Schema::hasColumn('admins', 'nickname'))->toBe(! $this->dropsColumnsOnRollback());
    expect(Schema::hasColumns('admins', ['id']))->toBeTrue();
});

test('a missing users table stops the migration before changing any table', function () {
    Schema::create('admins', fn ($table) => $table->id());
    config(['guardian.tables.users' => ['admins', 'missing_table']]);

    expect(fn () => (require $this->nicknameMigration())->up())
        ->toThrow(fn (TableConfigurationException $exception) => expect($exception->getMessage())->toBe(TableConfigurationException::missingUsersTable('missing_table', '`guardian.tables.users`')->getMessage()));
    expect(Schema::hasColumn('admins', 'nickname'))->toBeFalse();
});

test('rolling back skips a missing users table', function () {
    $this->expectNotToPerformAssertions();

    config(['guardian.tables.users' => ['missing_table']]);

    (require $this->nicknameMigration())->down();
});

test('a pretended migration lists the changes without checking the tables', function () {
    withoutNicknameColumn();
    $migration = require $this->nicknameMigration();

    $queries = DB::connection()->pretend(fn () => $migration->up());

    $alters = array_filter(array_column($queries, 'query'), fn (string $query): bool => str_starts_with($query, 'alter table'));

    expect(implode("\n", $alters))->toContain('nickname');
    expect(Schema::hasColumn('users', 'nickname'))->toBeFalse();
});

test('a users model class puts the column on its own connection', function () {
    withoutNicknameColumn();
    config(['database.connections.admins' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    Schema::connection('admins')->create('admins', fn ($table) => $table->id());

    // A table with the same name on the default connection must be left alone.
    Schema::create('admins', fn ($table) => $table->id());

    config(['guardian.tables.users' => ['users', OtherConnectionAdmin::class]]);

    $migration = require $this->nicknameMigration();
    $migration->up();

    expect(Schema::connection('admins')->hasColumn('admins', 'nickname'))->toBeTrue();
    expect(Schema::hasColumn('admins', 'nickname'))->toBeFalse();

    $migration->down();

    expect(Schema::connection('admins')->hasColumn('admins', 'nickname'))->toBe(! $this->dropsColumnsOnRollback('admins'));
    expect(Schema::hasColumn('users', 'nickname'))->toBe(! $this->dropsColumnsOnRollback());
    expect(Schema::hasColumn('admins', 'nickname'))->toBeFalse();
});

test('without configured users tables the models of the fortresses using the column get it', function () {
    withoutNicknameColumn();
    usersOfTheAdminModel();
    Schema::create('admins', fn ($table) => $table->id());
    useMigrationFortresses(
        Fortress::make()->basic()->migration($this->nicknameMigration()),
        Fortress::make()->admin()->guard('admin')->migration($this->nicknameMigration()),
    );

    $migration = require $this->nicknameMigration();
    $migration->up();

    expect(Schema::hasColumn('users', 'nickname'))->toBeTrue();
    expect(Schema::hasColumn('admins', 'nickname'))->toBeTrue();

    $migration->down();

    expect(Schema::hasColumn('users', 'nickname'))->toBe(! $this->dropsColumnsOnRollback());
    expect(Schema::hasColumn('admins', 'nickname'))->toBe(! $this->dropsColumnsOnRollback());
});

test('the users tables tell their model', function () {
    usersOfTheAdminModel();
    useMigrationFortresses(
        Fortress::make()->basic()->migration($this->nicknameMigration()),
        Fortress::make()->admin()->guard('admin')->migration($this->nicknameMigration()),
    );

    expect(array_column(UserTables::of($this->nicknameMigration()), 3))->toBe([User::class, Admin::class]);
});

test('a table on the default connection is changed once however it is named', function () {
    config(['guardian.tables.users' => [User::class, DefaultConnectionUser::class, 'users']]);

    expect(array_column(UserTables::of($this->nicknameMigration()), 3))->toBe([User::class]);
});

test('an empty list of users tables is like none configured', function () {
    useMigrationFortresses(Fortress::make()->basic()->migration($this->nicknameMigration()));
    $default = UserTables::of($this->nicknameMigration());

    config(['guardian.tables.users' => []]);

    expect($default)->not->toBe([]);
    expect(UserTables::of($this->nicknameMigration()))->toBe($default);
});

test('a users table named in the config has no model', function () {
    config(['guardian.tables.users' => ['users']]);

    expect(UserTables::of($this->nicknameMigration()))->toBe([[null, 'users', '`guardian.tables.users`', null]]);
});

test('a migration given with a relative path finds the fortresses using it', function () {
    withoutNicknameColumn();
    usersOfTheAdminModel();
    Schema::create('admins', fn ($table) => $table->id());
    useMigrationFortresses(
        Fortress::make()->basic(),
        Fortress::make()->admin()->guard('admin')->migration(dirname($this->nicknameMigration()).'/../migrations/'.basename($this->nicknameMigration())),
    );

    (require $this->nicknameMigration())->up();

    expect(Schema::hasColumn('admins', 'nickname'))->toBeTrue();
    expect(Schema::hasColumn('users', 'nickname'))->toBeFalse();
});

test('without configured users tables a fortress without the column leaves its table alone', function () {
    withoutNicknameColumn();
    usersOfTheAdminModel();
    Schema::create('admins', fn ($table) => $table->id());
    useMigrationFortresses(
        Fortress::make()->basic()->migration($this->nicknameMigration()),
        Fortress::make()->admin()->guard('admin')->migration($this->nicknameMigration(), fn (): bool => false),
    );

    (require $this->nicknameMigration())->up();

    expect(Schema::hasColumn('users', 'nickname'))->toBeTrue();
    expect(Schema::hasColumn('admins', 'nickname'))->toBeFalse();
});

test('without configured users tables or an eloquent provider the users table gets the column', function () {
    withoutNicknameColumn();
    config(['auth.providers.database_users' => ['driver' => 'database', 'table' => 'users']]);
    config(['auth.guards.database' => ['driver' => 'session', 'provider' => 'database_users']]);
    useMigrationFortresses(Fortress::make()->basic()->guard('database')->migration($this->nicknameMigration()));

    (require $this->nicknameMigration())->up();

    expect(Schema::hasColumn('users', 'nickname'))->toBeTrue();
});

test('a missing table of a fortress model names the fortress', function () {
    usersOfTheAdminModel();
    useMigrationFortresses(Fortress::make()->admin()->guard('admin')->migration($this->nicknameMigration()));

    expect(fn () => (require $this->nicknameMigration())->up())
        ->toThrow(TableConfigurationException::class, TableConfigurationException::missingUsersTable('admins', 'the model ['.Admin::class.'] of the fortress [admin]')->getMessage());
});
