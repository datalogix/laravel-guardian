<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Features\LoginFeature;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Fixtures\Features\CustomSlugLoginFeature;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->replaceFeature(LoginFeature::class, CustomSlugLoginFeature::class)->basic()]);
});

test('a feature replaced before the preset is used instead', function () {
    $this->get('/enter')->assertOk();
    $this->get('/login')->assertNotFound();
});
