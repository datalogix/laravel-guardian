<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Contracts\Routing\UrlGenerator;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->login(false)->fallbackLoginUrl('magic', fn (): UrlGenerator|string => url('/magic-link'))]);
});

test('without a login page the user goes where users login', function () {
    $this->actingAs($this->createUser());

    $this->get(Guardian::getLogoutFeature()->getUrl())->assertRedirect(url('/magic-link'));
});
