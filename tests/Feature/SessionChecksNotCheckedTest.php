<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->sessionCheck('name', fn (): bool => false, when: fn (): bool => false)]);
});

test('a check runs only when the fortress wants it', function () {
    $this->actingAs($this->createUser());

    expect(Guardian::getSessionChecks())->toBe([]);
    $this->get(Guardian::getConfirmPasswordFeature()->getUrl())->assertOk();
});
