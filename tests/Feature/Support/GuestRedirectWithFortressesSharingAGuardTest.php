<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Http\Middleware\SetUpFortress;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic(), Fortress::make()->basic()->id('app')->path('app')]);
});

beforeEach(function () {
    // As in a request: Laravel sets its default destination when the HTTP kernel is
    // made, before the application's and before Guardian wraps them.
    $this->app->make(HttpKernel::class);
});

test('a guest of a route of the current fortress goes to its login page', function () {
    // First, as on the routes of a fortress: Laravel moves `auth` before the middleware of `web` only.
    Route::middleware([SetUpFortress::class.':app', 'web', 'auth'])->get('/app/reports', fn (): string => 'reports');

    $this->get('/app/reports')->assertRedirect('/app/login');
});

test('a guest of a route of no fortress goes to the login page of the first fortress of the guard', function () {
    Route::middleware(['web', 'auth'])->get('/reports', fn (): string => 'reports');

    $this->get('/reports')->assertRedirect('/login');
});

test('a guest sent away by a route of the current fortress without a guard goes to its login page', function () {
    Route::middleware([SetUpFortress::class.':app', 'web'])->get('/app/reports', fn () => throw new AuthenticationException);

    $this->get('/app/reports')->assertRedirect('/app/login');
});
