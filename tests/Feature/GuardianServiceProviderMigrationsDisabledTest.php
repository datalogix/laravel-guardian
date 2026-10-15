<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianPluginKit\Testing\TestCase;

class GuardianServiceProviderMigrationsDisabledTest extends TestCase
{
    protected function fortresses(): array
    {
        return [
            Fortress::make()->basic()
                ->migration(dirname(__DIR__).'/Fixtures/migrations/2026_01_01_100001_add_nickname_column_to_users_table.php'),
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('guardian.migrations', false);
    }

    public function test_the_migrations_are_not_loaded_when_disabled(): void
    {
        $paths = implode('|', $this->app->make('migrator')->paths());

        $this->assertStringNotContainsString('add_nickname_column_to_users_table', $paths);
    }
}
