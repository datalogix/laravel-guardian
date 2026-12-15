<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Fixtures\Plugins\PingPlugin;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(PingPlugin::make(middleware: 'can:ping'))]);
});

test('plugins add middleware to the authenticated routes', function () {
    expect(Route::getRoutes()->getByName('ping')->gatherMiddleware())->toContain('can:ping');
    expect(Route::getRoutes()->getByName('auth.login')->gatherMiddleware())->not->toContain('can:ping');
});
