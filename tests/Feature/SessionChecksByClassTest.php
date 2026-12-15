<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Fixtures\RefusesBlockedName;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->sessionCheck('name', RefusesBlockedName::class)]);
});

test('an invokable class is made through the container', function () {
    $this->actingAs($this->createUser(['name' => 'Blocked']));

    $this->get(Guardian::getConfirmPasswordFeature()->getUrl())->assertRedirect(url('/login'));
    $this->assertGuest();
});
