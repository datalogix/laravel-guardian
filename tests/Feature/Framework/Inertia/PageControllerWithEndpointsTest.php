<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Fixtures\Inertia\EndpointsPageController;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->inertia()->basic()->passwordConfirmation(routeAction: EndpointsPageController::class)]);
});

test('endpoints with parameters are left out of the page', function () {
    $this->actingAs($this->createUser());

    expect($this->inertiaGet('/confirm-password')->json('props.endpoints'))->toBe(['destroy-all' => url('/confirm-password')]);
});
