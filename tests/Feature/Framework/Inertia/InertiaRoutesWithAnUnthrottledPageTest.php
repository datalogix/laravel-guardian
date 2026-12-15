<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Fixtures\Features\ThrottledPageFeature;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(function (): array {
        $fortress = Fortress::make()->inertia()->basic()->feature(ThrottledPageFeature::class);
        // No throttle: the feature hands the adapter a null in its place.
        $fortress->getFeature(ThrottledPageFeature::class)->configure(maxAttempts: false);

        return [$fortress];
    });
});

test('a page without a rate limit registers its endpoints', function () {
    $page = Route::getRoutes()->getByName('throttled');
    $destroy = Route::getRoutes()->getByName('throttled.destroy');

    expect($destroy)->not->toBeNull();
    expect($destroy->middleware())->toBe(array_values(array_filter($page->middleware())));
});
