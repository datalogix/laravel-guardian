<?php

namespace Datalogix\Guardian\Tests\Feature\Security;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Actions\Register;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Steps\AcceptTermsStep;
use Datalogix\Guardian\Tests\Concerns\PlantsSessionId;
use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

use function Orchestra\Testbench\Pest\defineEnvironment;

// Like SessionFixationTest, through the actions: without a front-end, so it also runs in the CI jobs without one.

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()->authenticationStep('terms', AcceptTermsStep::class)]);
});

uses(PlantsSessionId::class);

test('registering gets a new session id', function () {
    $planted = $this->plantSessionId(asCookie: false);

    app(Register::class)(['name' => 'New User', 'identifier' => 'new@example.com', 'password' => 'Password123!', 'password_confirmation' => 'Password123!']);

    $this->assertAuthenticated();
    expect(Session::getId())->not->toBe($planted);
});

test('starting an authentication step gets a new session id', function () {
    $user = $this->createUser(['name' => 'Needs Terms']);
    $planted = $this->plantSessionId(asCookie: false);

    app(Login::class)(['identifier' => $user->email, 'password' => 'password']);

    $this->assertGuest();
    expect(Session::getId())->not->toBe($planted);
});

test('logging in gets a new session id and csrf token', function () {
    $user = $this->createUser();
    $planted = $this->plantSessionId(asCookie: false);
    $token = Session::token();

    app(Login::class)(['identifier' => $user->email, 'password' => 'password']);

    $this->assertAuthenticatedAs($user);
    expect(Session::getId())->not->toBe($planted);
    expect(Session::token())->not->toBe($token);
});

test('a guard that keeps the session id still gets a new one', function () {
    Auth::extend('session', fn ($app, $name, array $config) => tap(new class($name, Auth::createUserProvider($config['provider']), $app['session.store'], $app['request']) extends SessionGuard
    {
        protected function updateSession($id): void
        {
            $this->session->put($this->getName(), $id);
        }
    }, fn (SessionGuard $guard) => $guard->setCookieJar($app['cookie'])));
    Auth::forgetGuards();
    $user = $this->createUser();
    $planted = $this->plantSessionId(asCookie: false);

    app(Login::class)(['identifier' => $user->email, 'password' => 'password']);

    $this->assertAuthenticatedAs($user);
    expect(Session::getId())->not->toBe($planted);
});
