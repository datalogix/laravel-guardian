<?php

namespace Datalogix\Guardian\Tests\Concerns;

/**
 * The fixture migration adding a user column the way plugins add theirs.
 */
trait UsesNicknameMigration
{
    protected function nicknameMigration(): string
    {
        return dirname(__DIR__).'/Fixtures/migrations/2026_01_01_100001_add_nickname_column_to_users_table.php';
    }

    protected function assertNicknameMigrationLoaded(bool $loaded): void
    {
        $this->assertSame($loaded, str_contains(implode('|', $this->app->make('migrator')->paths()), basename($this->nicknameMigration())));
    }
}
