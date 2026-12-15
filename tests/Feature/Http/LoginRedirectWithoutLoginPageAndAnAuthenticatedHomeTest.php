<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Plugins\DashboardPlugin;
use Illuminate\Contracts\Routing\UrlGenerator;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->login(false)->homeUrl(fn (): UrlGenerator|string => url('/dashboard'))->plugin(DashboardPlugin::make())]);
});

test('without any login page a guest of the home itself is refused rather than sent back to it', function () {
    $this->get('/dashboard')->assertUnauthorized();
});
