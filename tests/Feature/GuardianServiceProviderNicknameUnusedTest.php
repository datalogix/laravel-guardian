<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Concerns\InspectsGuardianBoot;
use Datalogix\Guardian\Tests\Concerns\UsesNicknameMigration;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(InspectsGuardianBoot::class, UsesNicknameMigration::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->migration(test()->nicknameMigration(), fn (): bool => false)]);
});

test('a user column migration is not loaded while no fortress uses it', function () {
    $this->assertNicknameMigrationLoaded(false);
    expect($this->about()['migrations'])->toBe('none in use');
});
