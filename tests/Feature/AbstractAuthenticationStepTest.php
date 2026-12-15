<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Flow\LoginAttempt;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Datalogix\Guardian\Testing\Fixtures\Admin;
use Datalogix\Guardian\Tests\Concerns\BuildsAbstractAuthenticationSteps;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(BuildsAbstractAuthenticationSteps::class);

test('by default it is pending for the user while the login waits on it', function () {
    Guardian::getDefaultFortress()->authenticationStep('defaults', $step = $this->stepWithDefaults());
    $user = $this->createUser();

    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($user));

    expect($step->hasPendingState())->toBeTrue();
    expect($user->is($step->resolveUser()))->toBeTrue();
});

test('by default it is not pending while the login waits on another step', function () {
    Guardian::getDefaultFortress()
        ->authenticationStep('other', $this->stepWithDefaults())
        ->authenticationStep('defaults', $step = $this->stepWithDefaults());

    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($this->createUser()));

    expect($step->hasPendingState())->toBeFalse();
    expect($step->resolveUser())->toBeNull();
});

test('by default it is not pending without a login', function () {
    Guardian::getDefaultFortress()->authenticationStep('defaults', $step = $this->stepWithDefaults());

    expect($step->hasPendingState())->toBeFalse();
    expect($step->resolveUser())->toBeNull();
});

test('by default its user is not found once deleted', function () {
    Guardian::getDefaultFortress()->authenticationStep('defaults', $step = $this->stepWithDefaults());
    $user = $this->createUser();

    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($user));
    $user->delete();

    expect($step->hasPendingState())->toBeTrue();
    expect($step->resolveUser())->toBeNull();
});

test('by default a user of another type with the same id is not resolved', function () {
    Guardian::getDefaultFortress()->authenticationStep('defaults', $step = $this->stepWithDefaults());
    $user = $this->createUser();
    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($user));
    expect($user->is($step->resolveUser()))->toBeTrue();

    $login = session('guardian.default.pending-login');
    $login['user'][0] = Admin::class;
    session(['guardian.default.pending-login' => $login]);

    expect($step->hasPendingState())->toBeTrue();
    expect($step->resolveUser())->toBeNull();
});

test('by default an expired login is not pending even without the middleware', function () {
    $this->freezeTime();
    Guardian::getDefaultFortress()->authenticationStep('defaults', $step = $this->stepWithDefaults());

    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($this->createUser()));
    $this->travel(901)->seconds();

    expect($step->hasPendingState())->toBeFalse();
    expect($step->resolveUser())->toBeNull();
    expect(Session::has('guardian.default.pending-login'))->toBeFalse();
});

test('starting keeps nothing by default', function () {
    $this->step()->start(new LoginAttempt($this->createUser()));

    expect(session()->all())->toBe([]);
});

it('is valid while its user is found', function () {
    expect($this->step()->canBeCompletedBy($this->createUser()))->toBeTrue();
    expect($this->step()->canBeCompletedBy(null))->toBeFalse();
});

test('a user who can access passes', function () {
    $step = $this->step($user = $this->createUser());

    $step->authorize($user);

    expect($step->cleared)->toBeFalse();
});

test('a user missing or blocked is refused and the step cleared', function (?array $attributes) {
    $user = $attributes === null ? null : $this->createUser($attributes);
    $step = $this->step($user);

    expect(fn () => $step->authorize($user))
        ->toThrow(fn (HttpException $exception) => expect($exception->getStatusCode())->toBe(403));

    expect($step->cleared)->toBeTrue();
})->with([
    'missing' => [null],
    'blocked since logging in started' => [['can_access' => false]],
]);

test('a user blocked since logging in started has the whole login forgotten', function () {
    Guardian::getDefaultFortress()->authenticationStep('defaults', $step = $this->stepWithDefaults());
    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($user = $this->createUser()));
    expect($step->hasPendingState())->toBeTrue();
    $user->forceFill(['can_access' => false])->save();

    expect(fn () => $step->authorize($user))->toThrow(HttpException::class);

    // So the next visit goes back to log in, instead of being refused until the login expires.
    expect(app(PostAuthenticationFlow::class)->findPendingLogin(Guardian::getDefaultFortress()))->toBeNull();
    expect($step->hasPendingState())->toBeFalse();
});

test('its state is kept under the fortress', function () {
    expect($this->step()->key('terms.user'))->toBe('guardian.default.terms.user');
});
