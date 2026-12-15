<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic(),
        Fortress::make()->admin(),
    ]);
});

test('fortresses sharing the same guard share the authentication state', function () {
    // Both fortresses use the "web" guard, so the session is shared.
    $this->actingAs($this->createUser());

    $this->get('/admin/login')->assertRedirect(url('/admin'));
});
