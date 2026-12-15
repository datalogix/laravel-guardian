<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Exceptions\FeatureConfigurationException;
use Datalogix\Guardian\Exceptions\RouteConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Http\Controllers\RouteAliasController;
use Datalogix\Guardian\Tests\Concerns\LoadsFortressRoutes;
use Illuminate\Routing\Route as RouteInstance;
use Illuminate\Support\Facades\Route;

uses(LoadsFortressRoutes::class);

test('no alias by default', function () {
    $this->loadRoutesOf(Fortress::make()->basic());

    expect(collect(Route::getRoutes()->getRoutes())->filter(fn (RouteInstance $route): bool => str_starts_with($route->getActionName(), RouteAliasController::class)))->toBeEmpty();
    $this->get('/sign-in')->assertNotFound();
});

test('aliases are trimmed and given once', function () {
    $this->loadRoutesOf(Fortress::make()->basic()->login(aliases: [' sign-in', 'sign-in', '/sign-in/', '//sign-in']));

    expect(collect(Route::getRoutes()->getRoutes())->filter(fn (RouteInstance $route): bool => $route->uri() === 'sign-in'))->toHaveCount(1);
    $this->get('/sign-in')->assertRedirect('/login');
});

test('an alias on the path of its own page fails', function () {
    expect(fn () => $this->loadRoutesOf(Fortress::make()->basic()->login(aliases: ['login'])))
        ->toThrow(FeatureConfigurationException::class, FeatureConfigurationException::aliasIsSlug('default', 'login', '/login')->getMessage());
});

test('an alias on the path of its own page with slashes fails', function () {
    expect(fn () => $this->loadRoutesOf(Fortress::make()->basic()->login(aliases: ['login/'])))
        ->toThrow(FeatureConfigurationException::class, FeatureConfigurationException::aliasIsSlug('default', 'login', '/login')->getMessage());
});

test('an alias on the path of its own page given with a trailing slash fails', function () {
    expect(fn () => $this->loadRoutesOf(Fortress::make()->basic()->login(routeSlug: 'login/', aliases: ['login'])))
        ->toThrow(FeatureConfigurationException::class, FeatureConfigurationException::aliasIsSlug('default', 'login', '/login')->getMessage());
});

test('an alias on the path of another page fails', function () {
    expect(fn () => $this->loadRoutesOf(Fortress::make()->basic()->registration()->login(aliases: ['register'])))
        ->toThrow(RouteConfigurationException::class, RouteConfigurationException::duplicateRoute('default', 'GET /register')->getMessage());
});

test('an alias redirects on the domain of the request', function () {
    $this->loadRoutesOf(Fortress::make()->basic()->domains(['one.test', 'two.test'])->login(aliases: ['sign-in']));

    foreach (['one.test', 'two.test'] as $domain) {
        $this->get("http://{$domain}/sign-in")->assertStatus(307)->assertRedirect("http://{$domain}/login");
    }
});
