<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Concerns\InspectsGuardianBoot;
use Datalogix\Guardian\Tests\Concerns\UsesNicknameMigration;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(InspectsGuardianBoot::class, UsesNicknameMigration::class);

defineEnvironment(function ($app) {
    $app['config']->set('guardian.migrations', false);

    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()->migration(test()->nicknameMigration(), fn (Fortress $fortress): bool => $fortress->getId() === 'default'),
        Fortress::make()->admin(),
    ]);
});

test('the migrations are not loaded when disabled', function () {
    $this->assertNicknameMigrationLoaded(false);
    expect($this->about()['migrations'])->toBe('not loaded (published)');
});
