<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Fixtures\Http\PostLogoutController;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->logout(routeAction: PostLogoutController::class)]);
});

test('the logout controller may be extended without a return type', function () {
    $this->actingAs($this->createUser());

    $this->get(Guardian::getLogoutFeature()->getUrl())->assertStatus(405);
    $this->post(Guardian::getLogoutFeature()->getUrl())->assertRedirect(Guardian::getLoginFeature()->getUrl());

    $this->assertGuest();
});
