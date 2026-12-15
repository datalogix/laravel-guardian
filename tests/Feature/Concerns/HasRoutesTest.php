<?php

namespace Datalogix\Guardian\Tests\Feature\Concerns;

use Datalogix\Guardian\Fortress;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()
            ->routes('custom-public', fn () => Route::get('custom-public', fn (): string => 'public-ok')->name('custom-public'))
            ->authenticatedRoutes('custom-auth', fn () => Route::get('custom-auth', fn (): string => 'auth-ok')->name('custom-auth')),
    ]);
});

test('a custom public route is registered', function () {
    $response = $this->get('/custom-public');

    $response->assertOk();
    $response->assertSeeText('public-ok');
});

test('a custom authenticated route requires login', function () {
    $response = $this->get('/custom-auth');

    $response->assertRedirect(url('/login'));
});

test('a custom authenticated route is reachable once logged in', function () {
    $this->actingAs($this->createUser());

    $response = $this->get('/custom-auth');

    $response->assertOk();
    $response->assertSeeText('auth-ok');
});

test('a middleware closure returning null adds none', function () {
    $fortress = Fortress::make()->id('app');
    $before = $fortress->getAuthenticatedMiddleware();

    $fortress->authenticatedMiddleware('nothing', fn (): null => null);

    expect($fortress->getAuthenticatedMiddleware())->toBe($before);
});

test('a middleware closure gets the fortress', function () {
    $fortress = Fortress::make()->id('app')
        ->authenticatedMiddleware('tenant', fn (Fortress $given): string => "tenant:{$given->getId()}");

    expect($fortress->getAuthenticatedMiddleware())->toContain('tenant:app');
});

test('middleware of the authenticated pages can be removed by name', function () {
    $fortress = Fortress::make()->id('app')
        ->authenticatedMiddleware('acme', 'acme-middleware')
        ->authenticatedMiddleware('tenant', 'tenant-middleware');

    expect($fortress->getAuthenticatedMiddleware())->toContain('acme-middleware');

    $middleware = $fortress->withoutAuthenticatedMiddleware('acme')->getAuthenticatedMiddleware();

    expect($middleware)->not->toContain('acme-middleware');
    expect($middleware)->toContain('tenant-middleware');
});

test('middleware of the authenticated pages can be left out with without middleware', function () {
    $fortress = Fortress::make()->id('app')
        ->authenticatedMiddleware('plans', fn (): string => 'plans-middleware')
        ->authenticatedMiddleware('tenant', 'tenant-middleware');

    expect($fortress->getAuthenticatedMiddleware())->toContain('plans-middleware');

    $middleware = $fortress->withoutMiddleware(['plans-middleware'])->getAuthenticatedMiddleware();

    expect($middleware)->not->toContain('plans-middleware');
    expect($middleware)->toContain('tenant-middleware');
});

test('the middleware of the authenticated pages is not repeated', function () {
    $fortress = Fortress::make()->id('app');
    $before = $fortress->getAuthenticatedMiddleware();

    $fortress->authenticatedMiddleware('plans', 'plans-middleware')
        ->authenticatedMiddleware('tenant', fn (): array => ['plans-middleware', 'tenant-middleware']);

    expect($fortress->getAuthenticatedMiddleware())->toBe([...$before, 'plans-middleware', 'tenant-middleware']);
});
