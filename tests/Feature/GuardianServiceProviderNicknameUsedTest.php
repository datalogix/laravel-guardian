<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Concerns\InspectsGuardianBoot;
use Datalogix\Guardian\Tests\Concerns\UsesNicknameMigration;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(InspectsGuardianBoot::class, UsesNicknameMigration::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()->migration(test()->nicknameMigration(), fn (Fortress $fortress): bool => $fortress->getId() === 'default'),
        Fortress::make()->admin(),
    ]);
});

test('a user column migration is loaded while a fortress uses it', function () {
    $this->assertNicknameMigrationLoaded(true);
    expect($this->about()['migrations'])->toBe('loaded');
});
