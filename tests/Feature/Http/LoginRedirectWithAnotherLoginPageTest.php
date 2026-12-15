<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Plugins\DashboardPlugin;
use Illuminate\Contracts\Routing\UrlGenerator;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->login(false)->fallbackLoginUrl('sso', fn (): UrlGenerator|string => url('/sso'))->plugin(DashboardPlugin::make())]);
});

test('without the login a guest is sent to another login page', function () {
    $this->get('/dashboard')->assertRedirect(url('/sso'));
});
