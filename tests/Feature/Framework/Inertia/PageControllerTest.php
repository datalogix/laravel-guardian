<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Plugins\DashboardPlugin;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->inertia()->basic()->plugin(DashboardPlugin::make())]);
});

test('a guest is sent to login from an authenticated page', function () {
    $this->inertiaGet('/dashboard')->assertRedirect(url('/login'));
});

test('an authenticated page gets its name and its status', function () {
    $this->actingAs($this->createUser());

    $this->assertInertiaPage(
        $this->withSession(['status' => 'Saved.'])->inertiaGet('/dashboard'),
        'Guardian/Dashboard',
        ['guardianPage' => 'dashboard', 'status' => 'Saved.'],
    );
});
