<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->argv = $_SERVER['argv'];
    $_SERVER['argv'] = ['artisan', 'config:clear'];

    // Two defaults would fail the validation.
    $this->withFortresses(fn (): array => [Fortress::make()->basic(), Fortress::make()->admin()->default()]);
});

afterEach(function () {
    $_SERVER['argv'] = $this->argv;
});

test('a maintenance command boots with fortresses that would fail the validation', function () {
    expect(Guardian::getFortresses())->toHaveCount(2);
});
