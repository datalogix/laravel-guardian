<?php

namespace Datalogix\Guardian\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Plugins\DashboardPlugin;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(DashboardPlugin::make())->authenticatedLayout('guardian-tests::app.authenticated')]);
});

test('the authenticated pages use the authenticated layout', function () {
    $this->actingAs($this->createUser());

    $this->get('/dashboard')->assertOk()->assertSee('app authenticated layout');
});
