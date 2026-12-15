<?php

namespace Datalogix\Guardian\Tests\Feature\Concerns;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->login(routeAction: false)]);
});

test('without the login page nobody logs in with the password', function () {
    $user = $this->createUser();
    $this->actingAs($user);
    Guardian::markPasswordConfirmed();

    expect(Guardian::loginMethodsFor($user))->toBe([]);
});
