<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianPluginKit\Testing\TestCase;

class GuardianServiceProviderUndoingMigrationsTest extends TestCase
{
    protected array $argv = [];

    protected function fortresses(): array
    {
        return [
            Fortress::make()->basic()
                ->migration(dirname(__DIR__).'/Fixtures/migrations/2026_01_01_100001_add_nickname_column_to_users_table.php', fn () => false),
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $this->argv = $_SERVER['argv'];
        $_SERVER['argv'] = ['artisan', 'migrate:rollback'];
    }

    protected function tearDown(): void
    {
        $_SERVER['argv'] = $this->argv;

        parent::tearDown();
    }

    public function test_rolling_back_finds_the_migrations_of_features_turned_off(): void
    {
        $paths = implode('|', $this->app->make('migrator')->paths());

        $this->assertStringContainsString('add_nickname_column_to_users_table', $paths);
    }
}
