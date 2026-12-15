<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Middleware\Authenticate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.guards.staff', ['driver' => 'session', 'provider' => 'users']);

    $this->withFortresses(fn (): array => [Fortress::make()->product()->default(), Fortress::make()->admin()->guard('staff')]);
});

/**
 * A route of the application, outside any fortress.
 *
 * @param  list<string>  $middleware
 */
function reportsRoute(array $middleware): string
{
    Route::middleware($middleware)->get('reports', fn (): string => 'reports of '.request()->user()?->getAuthIdentifier());

    return '/reports';
}

function defaultFortressReportsRoute(): string
{
    return reportsRoute(['web', ...Guardian::getAuthenticatedMiddleware()]);
}

/**
 * Alone, without the middleware of the fortress: `Authenticate` and `AuthenticateSession` take its id.
 */
function adminFortressReportsRoute(): string
{
    return reportsRoute(['web', ...Guardian::getFortress('admin')->getAuthenticatedMiddleware()]);
}

test('a guest is sent to the login of the default fortress', function () {
    $this->get(defaultFortressReportsRoute())->assertRedirect(Guardian::getLoginFeature()->getUrl());
});

test('a logged-in user of the default fortress gets through', function () {
    $user = $this->createUser(['email_verified_at' => now()]);
    $this->actingAs($user);

    $this->get(defaultFortressReportsRoute())->assertOk()->assertSeeText('reports of '.$user->getKey());
});

test('the logged-in requirements of the default fortress apply', function () {
    $this->actingAs($this->createUser(['email_verified_at' => null]));

    $this->get(defaultFortressReportsRoute())->assertRedirect(Guardian::getEmailVerificationPromptUrl());
});

test('a guest is sent to the login of another fortress', function () {
    $this->get(adminFortressReportsRoute())->assertRedirect(Guardian::getFortress('admin')->getLoginFeature()->getUrl());
});

test('a logged-in user of the guard of another fortress gets through', function () {
    $user = $this->createUser();
    $this->actingAs($user, 'staff');
    // actingAs() already makes it the guard of the request: a real request starts on the default one.
    Auth::shouldUse('web');

    $this->get(adminFortressReportsRoute())->assertOk()->assertSeeText('reports of '.$user->getKey());
});

test('a user of the default guard only is sent to the login of another fortress', function () {
    $this->actingAs($this->createUser(['email_verified_at' => now()]));

    $this->get(adminFortressReportsRoute())->assertRedirect(Guardian::getFortress('admin')->getLoginFeature()->getUrl());
});

test('authenticate without a fortress id checks the default fortress', function () {
    $this->actingAs($this->createUser(), 'staff');
    Auth::shouldUse('web');

    $this->get(reportsRoute(['web', Authenticate::class]))->assertRedirect(Guardian::getLoginFeature()->getUrl());
});
