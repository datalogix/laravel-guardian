<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->registration(false)->registration(aliases: ['sign-up'])]);
});

test('a page turned off has no alias', function () {
    $this->get('/sign-up')->assertNotFound();
});
