<?php

namespace Datalogix\Guardian\Tests\Feature\Testing;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\TestCase;
use Datalogix\Guardian\Tests\Concerns\UsesNicknameMigration;
use Illuminate\Support\Facades\Schema;

/**
 * A plugin may give its migrations relative to a file, as a fortress declares them by their real path.
 */
class PackageMigrationPathsTest extends TestCase
{
    use UsesNicknameMigration;

    /**
     * @var array<int, string>
     */
    protected array $migrationsRun = [];

    protected ?bool $migratedBeforeTheFortresses = null;

    protected function packageMigrationPaths(): array
    {
        return [dirname($this->nicknameMigration()).'/../migrations/'.basename($this->nicknameMigration())];
    }

    protected function fortresses(): array
    {
        $this->migratedBeforeTheFortresses = Schema::hasColumn('users', 'nickname');

        return [Fortress::make()->basic()->migration($this->nicknameMigration())];
    }

    protected function runMigration(string $path): void
    {
        $this->migrationsRun[] = basename($path);

        parent::runMigration($path);
    }

    public function test_a_migration_given_with_a_relative_path_runs_once(): void
    {
        $this->assertSame(1, array_count_values($this->migrationsRun)[basename($this->nicknameMigration())] ?? 0);
        $this->assertTrue(Schema::hasColumn('users', 'nickname'));
    }

    public function test_the_package_migrations_run_before_the_fortresses_are_registered(): void
    {
        $this->assertTrue($this->migratedBeforeTheFortresses);
    }
}
