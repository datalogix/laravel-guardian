<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Middleware\ThrottleRequests;
use Datalogix\Guardian\Tests\Fixtures\Features\ThrottledPageFeature;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(function (): array {
        $fortress = Fortress::make()->inertia()->basic()->feature(ThrottledPageFeature::class);
        $fortress->getFeature(ThrottledPageFeature::class)->configure();

        return [$fortress];
    });
});

test('neither a page nor its endpoints are throttled', function () {
    $page = Route::getRoutes()->getByName('throttled');
    $destroy = Route::getRoutes()->getByName('throttled.destroy');

    // The page asks for one: the adapter takes it off.
    expect($page->gatherMiddleware())->toContain(ThrottleRequests::class.':5,1,guardian:default:throttled:');

    foreach ([$page, $destroy] as $route) {
        $middleware = array_diff($route->gatherMiddleware(), $route->excludedMiddleware());

        expect(array_filter($middleware, fn ($name) => Str::startsWith($name, ['throttle:', ThrottleRequests::class.':'])))->toBe([]);
        expect($middleware)->toContain(Guardian::getAuthenticatedMiddlewareBeforeRequirements()[0]);
    }
});
