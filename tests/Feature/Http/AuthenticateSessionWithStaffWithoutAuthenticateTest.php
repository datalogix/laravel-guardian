<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Http\Middleware\Authenticate;
use Datalogix\Guardian\Testing\Fixtures\Plugins\DashboardPlugin;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

defineEnvironment(function ($app) {
    $app['config']->set('auth.guards.staff', ['driver' => 'session', 'provider' => 'users']);

    $this->withFortresses(fn (): array => [
        Fortress::make()->basic(),
        Fortress::make()->admin()->guard('staff')->plugin(DashboardPlugin::make())->withoutMiddleware([Authenticate::class]),
    ]);
});

test('a guest of a page of a fortress of another guard without authenticate passes through', function () {
    $this->get('/admin/dashboard')->assertOk();
});
