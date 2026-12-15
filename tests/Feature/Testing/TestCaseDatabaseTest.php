<?php

namespace Datalogix\Guardian\Tests\Feature\Testing;

use Datalogix\Guardian\Testing\TestCase;
use Illuminate\Support\Facades\Schema;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * A SQLite file stands in for the real database DB_CONNECTION picks, which outlives the test too.
 */
class TestCaseDatabaseTest extends TestCase
{
    private string $database;

    protected function resolveApplicationConfiguration($app)
    {
        $connection = $this->providedData()[0] ?? 'mariadb';

        $this->database = tempnam(sys_get_temp_dir(), 'guardian-db-');
        (new PDO("sqlite:{$this->database}"))->exec('create table left_by_another_test (id integer)');

        // The CI jobs on real databases set it for the other tests.
        $previous = getenv('DB_CONNECTION') ?: null;
        $this->setDatabaseConnection($connection);

        try {
            parent::resolveApplicationConfiguration($app);
        } finally {
            $this->setDatabaseConnection($previous);
        }

        $app['config']->set("database.connections.{$connection}", ['driver' => 'sqlite', 'database' => $this->database, 'prefix' => '']);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        @unlink($this->database);
    }

    private function setDatabaseConnection(?string $connection): void
    {
        if ($connection === null) {
            unset($_ENV['DB_CONNECTION'], $_SERVER['DB_CONNECTION']);
            putenv('DB_CONNECTION');

            return;
        }

        $_ENV['DB_CONNECTION'] = $_SERVER['DB_CONNECTION'] = $connection;
        putenv("DB_CONNECTION={$connection}");
    }

    /**
     * @return array<string, array{string}>
     */
    public static function realDatabases(): array
    {
        return ['mysql' => ['mysql'], 'mariadb' => ['mariadb'], 'pgsql' => ['pgsql']];
    }

    #[DataProvider('realDatabases')]
    public function test_db_connection_picks_the_database_and_every_test_starts_from_no_tables(string $connection): void
    {
        $this->assertSame($connection, config('database.default'));
        $this->assertFalse(Schema::hasTable('left_by_another_test'));
        $this->assertTrue(Schema::hasTable('users'));
    }

    #[DataProvider('otherConnections')]
    public function test_another_db_connection_keeps_sqlite_in_memory(string $connection): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function otherConnections(): array
    {
        return ['sqlsrv' => ['sqlsrv'], 'unknown' => ['oracle']];
    }

    public function test_the_users_table_is_dropped_when_rolled_back(): void
    {
        (require dirname(__DIR__, 3).'/src/Testing/database/migrations/0000_00_00_000000_create_users_table.php')->down();

        $this->assertFalse(Schema::hasTable('users'));
        $this->assertFalse(Schema::hasTable('password_reset_tokens'));
    }
}
