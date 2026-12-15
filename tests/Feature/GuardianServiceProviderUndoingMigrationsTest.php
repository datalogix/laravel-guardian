<?php

/**
 * The command is read from `argv` while the application boots, before a test can set it.
 */

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\GuardianServiceProvider;
use Datalogix\Guardian\Tests\Concerns\UsesNicknameMigration;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(UsesNicknameMigration::class);

defineEnvironment(function () {
    $this->argv = $_SERVER['argv'];
    $_SERVER['argv'] = ['artisan', '--env=testing', $this->providedData()[0]];

    $this->withFortresses(fn (): array => [Fortress::make()->basic()->migration(test()->nicknameMigration(), fn (): bool => false)]);
});

afterEach(function () {
    $_SERVER['argv'] = $this->argv;
});

test('undoing the migrations finds those of features turned off', function (string $command) {
    $this->assertNicknameMigrationLoaded(true);
})->with(array_combine(GuardianServiceProvider::ALL_MIGRATIONS_COMMANDS, array_map(fn (string $command): array => [$command], GuardianServiceProvider::ALL_MIGRATIONS_COMMANDS)));
