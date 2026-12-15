<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Flow\LoginAttempt;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.guards.staff', ['driver' => 'session', 'provider' => 'users']);

    $this->withFortresses(fn (): array => [
        Fortress::make()->basic(),
        Fortress::make()->admin()->guard('staff'),
    ]);
});

test('logging in to a fortress of another guard keeps its password hash on that guard', function () {
    $user = $this->createUser();

    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($user), fortress: Guardian::getFortress('admin'));

    expect(session()->has('password_hash_staff'))->toBeTrue();
    expect(session()->has('password_hash_web'))->toBeFalse();
});

test('revoking the other access keeps the remember me of this browser on the guard of its fortress', function () {
    $user = $this->createUser();
    $guard = Auth::guard('staff');
    $guard->login($user, remember: true);
    request()->cookies->set($guard->getRecallerName(), 'the cookie of this browser');
    Cookie::flushQueuedCookies();

    Guardian::getFortress('admin')->revokeOtherAccess($user);

    expect(Cookie::queued($guard->getRecallerName())?->getValue())->toContain($user->fresh()->getRememberToken());
});
