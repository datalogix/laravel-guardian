<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Exceptions\FrameworkConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Framework\FrameworkResolver;
use Datalogix\Guardian\Framework\Inertia\Controllers\LoginController;
use Datalogix\Guardian\Framework\Inertia\InertiaAdapter;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Middleware\ThrottleRequests as GuardianThrottleRequests;
use Datalogix\Guardian\Support\Routing\Redirector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\ThrottleRequestsWithRedis;
use Illuminate\Routing\Middleware\ValidateSignature;
use Illuminate\Support\Facades\Route;
use ReflectionMethod;

use function Orchestra\Testbench\Pest\defineRoutes;

defineRoutes(function () {
    Route::middleware('web')->get('/_redirect', fn (): mixed => Redirector::redirect(
        request('to', '/dashboard'),
        intended: request()->boolean('intended'),
        navigate: ! request()->boolean('reload'),
    ));
});

test('page components are named after the folder and the page', function () {
    $default = Fortress::make()->inertia();

    expect(app(InertiaAdapter::class)->componentFor('login'))->toBe('Guardian/Login');
    expect(app(InertiaAdapter::class)->componentFor('login', $default))->toBe('Guardian/Login');
    expect(app(InertiaAdapter::class)->componentFor('register', $default))->toBe('Guardian/Register');
    expect(app(InertiaAdapter::class)->componentFor('confirm-password', $default))->toBe('Guardian/ConfirmPassword');
});

test('a fortress can change the folder of its components', function () {
    $admin = Fortress::make()->inertia(folder: 'Admin/');

    expect(app(InertiaAdapter::class)->componentFor('login', $admin))->toBe('Admin/Login');
    expect(app(InertiaAdapter::class)->componentFor('register', $admin))->toBe('Admin/Register');
});

test('a fortress can point single pages elsewhere', function () {
    $fortress = Fortress::make()->inertia(folder: 'Auth', pages: ['login' => 'Custom/Entrar']);

    expect(app(InertiaAdapter::class)->componentFor('login', $fortress))->toBe('Custom/Entrar');
    expect(app(InertiaAdapter::class)->componentFor('register', $fortress))->toBe('Auth/Register');
});

test('a plugin names the component of its page', function () {
    Guardian::registerPages(Framework::Inertia, ['oauth-connections' => LoginController::class], componentNames: ['oauth-connections' => 'OAuthConnections']);

    expect(app(InertiaAdapter::class)->componentFor('oauth-connections'))->toBe('Guardian/OAuthConnections');
    expect(app(InertiaAdapter::class)->componentFor('oauth-connections', Fortress::make()->inertia(folder: 'Acme')))->toBe('Acme/OAuthConnections');
    expect(app(InertiaAdapter::class)->componentFor('plan-choice'))->toBe('Guardian/PlanChoice');
});

test('layouts are refused as the inertia pages choose their own', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->inertia()->basic()->layout('split'));

    expect(fn () => $registry->validate())
        ->toThrow(FrameworkConfigurationException::class, FrameworkConfigurationException::layoutsUnsupported('default')->getMessage());
});

test('signature and throttle middleware are told apart by alias or class', function (string $middleware, bool $isSignature, bool $isThrottle) {
    $matchesMiddleware = new ReflectionMethod(InertiaAdapter::class, 'matchesMiddleware');

    expect($matchesMiddleware->invoke(null, $middleware, ['signed', ValidateSignature::class]))->toBe($isSignature);
    expect($matchesMiddleware->invoke(null, $middleware, ['throttle', ThrottleRequests::class, ThrottleRequestsWithRedis::class, GuardianThrottleRequests::class]))->toBe($isThrottle);
})->with([
    'signed alias' => ['signed', true, false],
    'signed with a parameter' => ['signed:relative', true, false],
    'signature class' => [ValidateSignature::class, true, false],
    'throttle alias' => ['throttle:5,1', false, true],
    'throttle class' => [ThrottleRequests::class.':5,1', false, true],
    'named limiter' => [ThrottleRequests::using('pages'), false, true],
    'guardian throttle' => [GuardianThrottleRequests::class.':5,1,guardian:default:login:', false, true],
    'another one' => ['auth', false, false],
]);

test('a same host redirect stays a redirect', function () {
    $this->inertiaGet('/_redirect')->assertRedirect(url('/dashboard'));
});

test('a redirect without navigation is a full page visit', function () {
    $this->inertiaGet('/_redirect?reload=1')
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', url('/dashboard'));
});

test('a redirect to another host is a full page visit', function () {
    $this->inertiaGet('/_redirect?to='.urlencode('https://admin.example.org/home'))
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', 'https://admin.example.org/home');
});

test('a redirect to another port of the host is a full page visit', function () {
    $this->inertiaGet('/_redirect?to='.urlencode('http://localhost:3000/home'))
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', 'http://localhost:3000/home');
});

test('an intended url on another host is a full page visit and is pulled', function () {
    $this->withSession(['url.intended' => 'https://app.example.org/billing'])
        ->inertiaGet('/_redirect?intended=1')
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', 'https://app.example.org/billing')
        ->assertSessionMissing('url.intended');
});

test('a same host intended url stays a redirect', function () {
    $this->withSession(['url.intended' => url('/billing')])
        ->inertiaGet('/_redirect?intended=1')
        ->assertRedirect(url('/billing'))
        ->assertSessionMissing('url.intended');
});

test('a redirect to the same origin with the scheme in capitals stays a redirect', function () {
    $response = new RedirectResponse('HTTPS://app.example.org/billing');
    $request = Request::create('https://app.example.org/');
    $request->headers->set('X-Inertia', 'true');

    expect(InertiaAdapter::adaptRedirect($response, $request))->toBe($response);
});

test('a redirect to the same origin stays a redirect', function (string $target) {
    $response = new RedirectResponse($target);
    $request = Request::create('https://app.example.org/');
    $request->headers->set('X-Inertia', 'true');

    expect(InertiaAdapter::adaptRedirect($response, $request))->toBe($response);
})->with([
    'host in capitals' => ['https://APP.example.org/billing'],
    'without the scheme' => ['//app.example.org/billing'],
    'with the default port' => ['https://app.example.org:443/billing'],
]);

test('a redirect to another scheme of the host and port is a full page visit', function () {
    $request = Request::create('https://app.example.org/');
    $request->headers->set('X-Inertia', 'true');
    // Inertia::location() reads the request of the container, not the one given to adaptRedirect().
    $this->app->instance('request', $request);

    $response = InertiaAdapter::adaptRedirect(new RedirectResponse('http://app.example.org:443/billing'), $request);

    expect($response->getStatusCode())->toBe(409);
    expect($response->headers->get('X-Inertia-Location'))->toBe('http://app.example.org:443/billing');
});

test('a redirect to a relative url stays a redirect', function () {
    $response = new RedirectResponse('/dashboard');
    $request = Request::create('/');
    $request->headers->set('X-Inertia', 'true');

    expect(InertiaAdapter::adaptRedirect($response, $request))->toBe($response);
});

test('a request that is not from inertia keeps the redirect', function () {
    $this->get('/_redirect?reload=1')->assertRedirect(url('/dashboard'));
    $this->get('/_redirect?to='.urlencode('https://admin.example.org/home'))->assertRedirect('https://admin.example.org/home');
});

test('a page response to another host is a full page visit', function () {
    $this->createUser(['email' => 'inertia@example.com', 'email_verified_at' => now()]);

    $this->withSession(['url.intended' => 'https://app.example.org/billing'])
        ->inertiaPost('/login', ['identifier' => 'inertia@example.com', 'password' => 'password'])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', 'https://app.example.org/billing');
});

test('the pages take the component names of an adapter registered in place of the bundled one', function () {
    app(FrameworkResolver::class)->register(new class extends InertiaAdapter {});
    Guardian::registerPages(Framework::Inertia, ['login' => LoginController::class], componentNames: ['login' => 'LoginForm']);

    $this->assertInertiaPage($this->inertiaGet('/login'), 'Guardian/LoginForm');
});
