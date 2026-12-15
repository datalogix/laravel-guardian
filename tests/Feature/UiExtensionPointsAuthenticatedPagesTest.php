<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\Plugins\DashboardPlugin;
use Datalogix\Guardian\Tests\Fixtures\Plugins\PingPlugin;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->product()->default()->plugin(DashboardPlugin::make())
            ->plugin(PingPlugin::make())
            ->authenticatedPage('ping', 'Ping', order: 5)
            ->authenticatedPage('missing', 'Missing'),
    ]);
});

test('authenticated pages follow their order and the features that are on', function () {
    $fortress = Guardian::getDefaultFortress();

    expect(array_column($fortress->getAuthenticatedPages(), 'page'))->toBe(['ping', 'dashboard']);
    expect($fortress->isAuthenticatedPage('ping'))->toBeTrue();
    // Listed in the menu, a page still gets the logged-in layout only when its feature says so.
    expect($fortress->usesAuthenticatedLayout('ping'))->toBeFalse();
    expect($fortress->usesAuthenticatedLayout('dashboard'))->toBeTrue();
});

test('an authenticated page is removed', function () {
    $fortress = Guardian::getDefaultFortress()->withoutAuthenticatedPage('dashboard');

    expect(array_column($fortress->getAuthenticatedPages(), 'page'))->toBe(['ping']);
    expect($fortress->isAuthenticatedPage('dashboard'))->toBeFalse();
    expect($fortress->usesAuthenticatedLayout('dashboard'))->toBeTrue();
});

test('an authenticated page of a feature turned off is not listed', function () {
    $fortress = Fortress::make()->id('app')->authenticatedPage('login', 'Login');

    expect($fortress->isAuthenticatedPage('login'))->toBeTrue();
    expect($fortress->getAuthenticatedPages())->toBe([]);
});
