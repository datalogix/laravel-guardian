<?php

namespace Datalogix\Guardian\Tests\Feature\Testing;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Plugins\DashboardPlugin;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('inertia');

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->inertia()->basic()->plugin(DashboardPlugin::make())]);
});

test('the dashboard page has nothing to post to', function () {
    expect(Route::getRoutes()->getByName('dashboard'))->not->toBeNull();
    expect(Route::getRoutes()->getByName('dashboard.submit'))->toBeNull();
});
