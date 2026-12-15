<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Inertia\Controllers\LoginController;
use Illuminate\Routing\RedirectController;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->inertia()->basic()]);
});

test('page routes point to the inertia controllers', function () {
    $route = Route::getRoutes()->getByName('auth.login');

    expect($route->getActionName())->toBe(LoginController::class);
    expect($route->methods())->toBe(['GET', 'HEAD']);
});

test('pages get their submit endpoint', function () {
    $submit = Route::getRoutes()->getByName('auth.login.submit');

    expect($submit)->not->toBeNull();
    expect($submit->methods())->toBe(['POST']);
    expect($submit->uri())->toBe('login');
    expect($submit->getActionName())->toBe(LoginController::class.'@submit');

    foreach (['auth.password.forgot', 'auth.password.reset', 'auth.password.confirm'] as $page) {
        expect(Route::getRoutes()->getByName("{$page}.submit"))->not->toBeNull("{$page}.submit is not registered");
    }
});

test('the reset password endpoint is not behind the signed middleware', function () {
    $page = Route::getRoutes()->getByName('auth.password.reset');
    $submit = Route::getRoutes()->getByName('auth.password.reset.submit');

    expect($page->middleware())->toContain('signed');
    expect($submit->middleware())->not->toContain('signed');
    expect($submit->uri())->toBe('reset-password');
});

test('a custom route action gets no bundled endpoints', function () {
    $fortress = Fortress::make()->id('custom')->inertia()->login(routeAction: fn (): string => 'custom');

    Route::name('custom.')->group(fn () => $fortress->getLoginFeature()->registerRoutesIfEnabled());
    Route::getRoutes()->refreshNameLookups();

    expect(Route::getRoutes()->getByName('custom.auth.login'))->not->toBeNull();
    expect(Route::getRoutes()->getByName('custom.auth.login.submit'))->toBeNull();
});

test('a controller that is not a page gets no bundled endpoints', function () {
    $fortress = Fortress::make()->id('custom')->inertia()->login(routeAction: RedirectController::class);

    Route::name('custom.')->group(fn () => $fortress->getLoginFeature()->registerRoutesIfEnabled());
    Route::getRoutes()->refreshNameLookups();

    expect(Route::getRoutes()->getByName('custom.auth.login'))->not->toBeNull();
    expect(Route::getRoutes()->getByName('custom.auth.login.submit'))->toBeNull();
});
