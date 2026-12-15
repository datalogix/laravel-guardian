<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Exceptions\FortressRegistryConfigurationException;
use Datalogix\Guardian\Exceptions\RouteConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Tests\Concerns\LoadsFortressRoutes;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RouteInstance;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Route;

uses(LoadsFortressRoutes::class);

/**
 * Like `loadRoutesOf()`, but keeping the routes the application already has.
 */
function registerRoutesOver(Fortress $fortress): void
{
    $registry = new FortressRegistry;
    $registry->register($fortress);
    app()->instance(FortressRegistry::class, $registry);

    $registry->registerRoutes();

    Route::getRoutes()->refreshNameLookups();
}

test('two fortresses on the same path fail', function () {
    expect(fn () => $this->loadRoutesOf(Fortress::make()->basic(), Fortress::make()->basic('customer')))
        ->toThrow(FortressRegistryConfigurationException::class, 'The fortresses [default] and [customer] both register [GET /login].');
});

test('two pages of one fortress on the same path fail', function () {
    expect(fn () => $this->loadRoutesOf(Fortress::make()->basic()->registration(routeSlug: 'login')))
        ->toThrow(RouteConfigurationException::class, 'The fortress [default] registers [GET /login] twice.');
});

test('two pages of one fortress with the same route name fail', function () {
    expect(fn () => $this->loadRoutesOf(Fortress::make()->basic()->registration(routeName: 'auth.login')))
        ->toThrow(RouteConfigurationException::class, 'The fortress [default] names two routes [auth.login].');
});

test('fortresses on their own domains pass', function () {
    $this->loadRoutesOf(
        Fortress::make()->basic()->domain('app.example.com'),
        Fortress::make()->basic('customer')->domain('customer.example.com'),
    );

    expect(Route::has('auth.login'))->toBeTrue();
    expect(Route::has('guardian.customer.auth.login'))->toBeTrue();
});

test('two fortresses on the same domain and path fail', function () {
    expect(fn () => $this->loadRoutesOf(
        Fortress::make()->basic()->domain('app.example.com'),
        Fortress::make()->basic('customer')->domain('app.example.com'),
    ))->toThrow(FortressRegistryConfigurationException::class, 'The fortresses [default] and [customer] both register [GET app.example.com/login].');
});

test('a fortress on a domain is reached before one on every domain', function () {
    $this->loadRoutesOf(
        Fortress::make()->basic(),
        Fortress::make()->basic('customer')->domain('customer.example.com'),
    );

    expect(Route::getRoutes()->match(Request::create('http://customer.example.com/login'))->getName())->toBe('guardian.customer.auth.login');
    expect(Route::getRoutes()->match(Request::create('http://app.example.com/login'))->getName())->toBe('auth.login');
});

test('a route of the application given to a fortress counts too', function () {
    expect(fn () => $this->loadRoutesOf(
        Fortress::make()->basic()->routes('reports', fn () => Route::get('/reports', fn (): string => 'default')),
        Fortress::make()->id('customer')->routes('reports', fn () => Route::get('/reports', fn (): string => 'customer')),
    ))->toThrow(FortressRegistryConfigurationException::class, 'The fortresses [default] and [customer] both register [GET /reports].');
});

test('a route added outside the group of the fortress is left to the application', function () {
    $health = fn () => Route::getRoutes()->add(new RouteInstance('GET', 'health', fn (): string => 'ok'));

    $this->loadRoutesOf(
        Fortress::make()->basic()->routes('health', $health),
        Fortress::make()->admin()->routes('health', $health),
    );

    expect(Route::getRoutes()->match(Request::create('/health'))->uri())->toBe('health');
});

test('a fortress on the path of a route of the application fails', function () {
    Route::setRoutes(new RouteCollection);
    Route::get('/login', fn (): string => 'application')->name('app.login');

    expect(fn () => registerRoutesOver(Fortress::make()->basic()))
        ->toThrow(RouteConfigurationException::class, 'The fortress [default] registers [GET /login], which a route of the application already has.');
});

test('a fortress naming a route like a route of the application fails', function () {
    Route::setRoutes(new RouteCollection);
    Route::get('/entrar', fn (): string => 'application')->name('auth.login');

    expect(fn () => registerRoutesOver(Fortress::make()->basic()))
        ->toThrow(RouteConfigurationException::class, 'The fortress [default] names a route [auth.login], which a route of the application already has.');
});

test('a fortress beside the routes of the application passes', function () {
    Route::setRoutes(new RouteCollection);
    Route::get('/sign', fn (): string => 'application')->name('app.sign');

    registerRoutesOver(Fortress::make()->basic());

    expect(Route::getRoutes()->match(Request::create('/sign'))->getName())->toBe('app.sign');
    expect(Route::getRoutes()->match(Request::create('/login'))->getName())->toBe('auth.login');
});

test('a reset registry forgets the routes it claimed', function () {
    $this->loadRoutesOf(Fortress::make()->basic());

    $registry = app(FortressRegistry::class);
    $registry->reset();
    $registry->register(Fortress::make()->basic('customer'));
    Route::setRoutes(new RouteCollection);

    $registry->registerRoutes();

    Route::getRoutes()->refreshNameLookups();

    expect(Route::has('guardian.customer.auth.login'))->toBeTrue();
});

test('a route of the application can be named while a fortress registers its routes', function () {
    Route::get('/dashboard', fn (): string => 'dashboard')->name('dashboard');
    Route::getRoutes()->refreshNameLookups();
    // Made before, as by the providers of an application once it boots.
    app('url');
    $url = null;

    registerRoutesOver(Fortress::make()->basic()->routes('reports', function () use (&$url): void {
        $url = route('dashboard');
    }));

    expect($url)->toBe('http://localhost/dashboard');
});

test('a URL generator first made while a fortress registers its routes keeps those of the application', function () {
    Route::get('/dashboard', fn (): string => 'dashboard')->name('dashboard');
    Route::getRoutes()->refreshNameLookups();

    registerRoutesOver(Fortress::make()->basic()->routes('reports', fn () => app('url')));

    expect(route('dashboard'))->toBe('http://localhost/dashboard');
});
