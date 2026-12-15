<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Guardian;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => []);
});

// Right after `composer require`: no fortress yet, and artisan has to keep working.
test('artisan runs before any fortress is registered', function () {
    expect(Guardian::getFortresses())->toBe([]);

    $this->artisan('about')->assertSuccessful();
});
