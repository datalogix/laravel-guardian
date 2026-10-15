<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class MigrationsTest extends TestCase
{
    protected function nicknameMigration(): string
    {
        return dirname(__DIR__).'/Fixtures/migrations/2026_01_01_100001_add_nickname_column_to_users_table.php';
    }

    /**
     * With a user column added the way plugins add theirs.
     */
    protected function packageMigrationPaths(): array
    {
        return [...parent::packageMigrationPaths(), $this->nicknameMigration()];
    }

    protected function migrate(string $direction): void
    {
        $paths = $this->packageMigrationPaths();

        foreach ($direction === 'down' ? array_reverse($paths) : $paths as $path) {
            (require $path)->{$direction}();
        }
    }

    protected function assertMigrated(bool $migrated): void
    {
        $this->assertSame($migrated, Schema::hasColumn('users', 'nickname'), 'users.nickname');
    }

    public function test_rolling_back_removes_what_they_added_and_nothing_else(): void
    {
        $this->assertMigrated(true);

        $this->migrate('down');

        $this->assertMigrated(false);
        $this->assertTrue(Schema::hasColumns('users', ['id', 'name', 'email', 'password']));
    }

    public function test_they_run_again_after_a_rollback(): void
    {
        $this->migrate('down');
        $this->migrate('up');

        $this->assertMigrated(true);
        $this->createUser(['nickname' => 'Jay']);
    }

    public function test_running_them_twice_changes_nothing(): void
    {
        $this->migrate('up');

        $this->assertMigrated(true);
    }

    public function test_a_user_column_goes_on_every_configured_users_table(): void
    {
        Schema::create('admins', fn ($table) => $table->id());
        config(['guardian.tables.users' => ['users', 'admins']]);

        $migration = require $this->nicknameMigration();
        $migration->down();
        $migration->up();

        $this->assertTrue(Schema::hasColumn('users', 'nickname'));
        $this->assertTrue(Schema::hasColumn('admins', 'nickname'));

        $migration->down();

        $this->assertFalse(Schema::hasColumn('admins', 'nickname'));
        $this->assertTrue(Schema::hasColumns('admins', ['id']));
    }

    public function test_a_user_column_needs_the_users_table(): void
    {
        config(['guardian.tables.users' => ['missing_table']]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('[missing_table] table of guardian.tables.users does not exist');

        (require $this->nicknameMigration())->up();
    }
}
