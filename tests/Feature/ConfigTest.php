<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\GuardianPluginKit\Testing\Fixtures\Admin;
use Datalogix\GuardianPluginKit\Testing\Fixtures\OtherConnectionAdmin;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class ConfigTest extends TestCase
{
    public function test_the_config_file_loads_without_deprecations_when_no_framework_is_set(): void
    {
        $previous = getenv('GUARDIAN_FRAMEWORK');
        putenv('GUARDIAN_FRAMEWORK');
        unset($_ENV['GUARDIAN_FRAMEWORK'], $_SERVER['GUARDIAN_FRAMEWORK']);

        $deprecations = [];
        set_error_handler(function (int $errno, string $message) use (&$deprecations) {
            $deprecations[] = $message;

            return true;
        }, E_DEPRECATED | E_USER_DEPRECATED);

        try {
            $config = require dirname(__DIR__, 2).'/config/guardian.php';
        } finally {
            restore_error_handler();

            if ($previous !== false) {
                putenv("GUARDIAN_FRAMEWORK={$previous}");
            }
        }

        $this->assertSame([], $deprecations);
        $this->assertSame(Framework::Livewire, $config['framework']);
    }

    protected function nicknameMigration(): string
    {
        return dirname(__DIR__).'/Fixtures/migrations/2026_01_01_100001_add_nickname_column_to_users_table.php';
    }

    public function test_a_missing_users_table_stops_the_migration_before_changing_any_table(): void
    {
        Schema::create('admins', function ($table) {
            $table->id();
        });

        config(['guardian.tables.users' => ['admins', 'missing_table']]);

        $migration = require $this->nicknameMigration();

        try {
            $migration->up();
            $this->fail('The migration ran with a missing users table.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('[missing_table] table of guardian.tables.users does not exist', $exception->getMessage());
        }

        $this->assertFalse(Schema::hasColumn('admins', 'nickname'));

        // Rolling back skips the table that is not there.
        $migration->down();
    }

    public function test_a_pretended_migration_lists_the_changes_without_checking_the_tables(): void
    {
        $migration = require $this->nicknameMigration();

        $queries = DB::connection()->pretend(fn () => $migration->up());

        $alters = array_filter(array_column($queries, 'query'), fn (string $query): bool => str_starts_with($query, 'alter table'));

        $this->assertStringContainsString('nickname', implode("\n", $alters));
        $this->assertFalse(Schema::hasColumn('users', 'nickname'));
    }

    public function test_a_users_model_class_puts_the_column_on_its_own_connection(): void
    {
        config(['database.connections.admins' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);

        Schema::connection('admins')->create('admins', function ($table) {
            $table->id();
        });

        // A table with the same name on the default connection must be left alone.
        Schema::create('admins', function ($table) {
            $table->id();
        });

        config(['guardian.tables.users' => ['users', OtherConnectionAdmin::class]]);

        $migration = require $this->nicknameMigration();
        $migration->up();

        $this->assertTrue(Schema::connection('admins')->hasColumn('admins', 'nickname'));
        $this->assertFalse(Schema::hasColumn('admins', 'nickname'));

        $migration->down();

        $this->assertFalse(Schema::connection('admins')->hasColumn('admins', 'nickname'));
        $this->assertFalse(Schema::hasColumn('users', 'nickname'));
    }

    public function test_without_configured_users_tables_the_models_of_the_fortresses_using_the_column_get_it(): void
    {
        $this->app['config']->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => Admin::class]);
        $this->app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'admins']);

        Schema::create('admins', function ($table) {
            $table->id();
        });

        $registry = new FortressRegistry;
        $registry->register(Fortress::make()->basic()->migration($this->nicknameMigration()));
        $registry->register(Fortress::make()->admin()->guard('admin')->migration($this->nicknameMigration()));
        $this->app->instance(FortressRegistry::class, $registry);

        config(['guardian.tables.users' => null]);

        $migration = require $this->nicknameMigration();
        $migration->up();

        $this->assertTrue(Schema::hasColumn('users', 'nickname'));
        $this->assertTrue(Schema::hasColumn('admins', 'nickname'));

        $migration->down();

        $this->assertFalse(Schema::hasColumn('users', 'nickname'));
        $this->assertFalse(Schema::hasColumn('admins', 'nickname'));
    }

    public function test_without_configured_users_tables_a_fortress_without_the_column_leaves_its_table_alone(): void
    {
        $this->app['config']->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => Admin::class]);
        $this->app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'admins']);

        Schema::create('admins', function ($table) {
            $table->id();
        });

        $registry = new FortressRegistry;
        $registry->register(Fortress::make()->basic()->migration($this->nicknameMigration()));
        $registry->register(Fortress::make()->admin()->guard('admin')->migration($this->nicknameMigration(), fn () => false));
        $this->app->instance(FortressRegistry::class, $registry);

        config(['guardian.tables.users' => null]);

        (require $this->nicknameMigration())->up();

        $this->assertTrue(Schema::hasColumn('users', 'nickname'));
        $this->assertFalse(Schema::hasColumn('admins', 'nickname'));
    }

    public function test_without_configured_users_tables_or_an_eloquent_provider_the_users_table_gets_the_column(): void
    {
        $this->app['config']->set('auth.providers.database_users', ['driver' => 'database', 'table' => 'users']);
        $this->app['config']->set('auth.guards.database', ['driver' => 'session', 'provider' => 'database_users']);

        $registry = new FortressRegistry;
        $registry->register(Fortress::make()->basic()->guard('database')->migration($this->nicknameMigration()));
        $this->app->instance(FortressRegistry::class, $registry);

        config(['guardian.tables.users' => null]);

        (require $this->nicknameMigration())->up();

        $this->assertTrue(Schema::hasColumn('users', 'nickname'));
    }

    public function test_a_missing_table_of_a_fortress_model_names_the_fortress(): void
    {
        $this->app['config']->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => Admin::class]);
        $this->app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'admins']);

        $registry = new FortressRegistry;
        $registry->register(Fortress::make()->admin()->guard('admin')->migration($this->nicknameMigration()));
        $this->app->instance(FortressRegistry::class, $registry);

        config(['guardian.tables.users' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The [admins] table of the model ['.Admin::class.'] of the [admin] fortress does not exist.');

        (require $this->nicknameMigration())->up();
    }
}
