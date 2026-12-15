<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Closure;
use Datalogix\Guardian\Support\Routing\GuestRedirect;
use Datalogix\Guardian\Tests\Fixtures\ClosureMiddlewareController;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Route;
use ReflectionProperty;

beforeEach(function () {
    // As in a request: Laravel sets its default destination when the HTTP kernel is
    // made, before the application's and before Guardian wraps them.
    $this->app->make(HttpKernel::class);
});

function defineDashboard(): void
{
    Route::middleware(['web', 'auth'])->get('/dashboard', fn (): string => 'dashboard');
}

test('a guest of an application route is sent to the login page', function () {
    defineDashboard();

    $this->get('/dashboard')->assertRedirect('/login');
});

test('a closure middleware of the route is passed over', function () {
    Route::middleware(['web', 'auth'])->get('/dashboard', ClosureMiddlewareController::class);

    $this->get('/dashboard')->assertRedirect('/login');
});

test('the page the guest asked for is kept for after the login', function () {
    defineDashboard();

    $this->get('/dashboard');

    expect(session('url.intended'))->toBe(url('/dashboard'));
});

test('a json request still gets a 401', function () {
    defineDashboard();

    $this->getJson('/dashboard')->assertUnauthorized();
});

test('a destination chosen by the application is kept', function () {
    // What redirectGuestsTo() in bootstrap/app.php does, before Guardian boots.
    Authenticate::redirectUsing(fn (): string => '/entrar');
    GuestRedirect::wrap();

    defineDashboard();

    $this->get('/dashboard')->assertRedirect('/entrar');
});

function giveNoDestination(?Closure $previous): void
{
    // An application whose kernel is not made by ApplicationBuilder, or that set the destination to null.
    foreach ([Authenticate::class, AuthenticationException::class] as $class) {
        (new ReflectionProperty($class, 'redirectToCallback'))->setValue(null, $previous);
    }

    GuestRedirect::wrap();
    defineDashboard();
}

test('a guest is sent to the login page when the application has no destination', function () {
    giveNoDestination(null);

    $this->get('/dashboard')->assertRedirect('/login');
});

test('a guest is sent to the login page when the destination of the application is null', function () {
    giveNoDestination(fn (): ?string => null);

    $this->get('/dashboard')->assertRedirect('/login');
});

test('a login route of the application is kept', function () {
    Route::get('/my-login', fn (): string => 'login')->name('login');
    Route::getRoutes()->refreshNameLookups();
    defineDashboard();

    $this->get('/dashboard')->assertRedirect('/my-login');
});

test('every class laravel gives the destination to is wrapped', function () {
    foreach ([Authenticate::class, AuthenticateSession::class, AuthenticationException::class] as $class) {
        $callback = (new ReflectionProperty($class, 'redirectToCallback'))->getValue();

        expect($callback)->toBeInstanceOf(GuestRedirect::class, $class)
            ->and($callback(Request::create('/dashboard')))->toBe(url('/login'), $class);
    }
});

test('wrapping again does not wrap the wrapper', function () {
    $before = (new ReflectionProperty(Authenticate::class, 'redirectToCallback'))->getValue();

    GuestRedirect::wrap();

    expect((new ReflectionProperty(Authenticate::class, 'redirectToCallback'))->getValue())->toBe($before);
});
