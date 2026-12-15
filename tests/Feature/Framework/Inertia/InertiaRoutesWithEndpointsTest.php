<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Fixtures\Inertia\EndpointsPageController;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->inertia()->basic()->passwordConfirmation(routeAction: EndpointsPageController::class)]);
});

test('a page registers all of its endpoints', function () {
    foreach (array_keys(EndpointsPageController::endpoints()) as $endpoint) {
        expect(Route::getRoutes()->getByName("auth.password.confirm.{$endpoint}"))
            ->not->toBeNull("auth.password.confirm.{$endpoint} is not registered");
    }

    $destroy = Route::getRoutes()->getByName('auth.password.confirm.destroy');

    expect($destroy->wheres)->toBe(['item' => '[0-9]+']);
    expect($destroy->methods())->toBe(['DELETE']);
});

test('endpoints keep the page middleware', function () {
    $page = Route::getRoutes()->getByName('auth.password.confirm');
    $destroyAll = Route::getRoutes()->getByName('auth.password.confirm.destroy-all');

    expect($destroyAll->middleware())->toBe($page->middleware());
});
