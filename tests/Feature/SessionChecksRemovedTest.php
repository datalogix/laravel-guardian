<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->sessionCheck('name', fn (): bool => false)->withoutSessionCheck('name')]);
});

test('a check can be removed', function () {
    $this->actingAs($this->createUser());

    expect(Guardian::getSessionChecks())->not->toHaveKey('name');
    $this->get(Guardian::getConfirmPasswordFeature()->getUrl())->assertOk();
});
