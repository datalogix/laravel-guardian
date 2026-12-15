<?php

namespace Datalogix\Guardian\Tests\Feature\Concerns;

use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Middleware\RequirePassword;
use Illuminate\Support\Facades\Session;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'users']);
});

test('middleware and url are null when the feature is disabled', function () {
    $fortress = Fortress::make()->id('example');

    expect($fortress->getPasswordConfirmationMiddleware())->toBeNull();
    expect($fortress->getConfirmPasswordUrl())->toBeNull();
});

test('middleware and url are available when the feature is enabled', function () {
    $fortress = Fortress::make()->basic();

    expect($fortress->getPasswordConfirmationMiddleware())->toBe(RequirePassword::class.':default');
    expect($fortress->getConfirmPasswordUrl())->toContain('/confirm-password');
});

test('the page turned on through its feature gets guardians middleware', function () {
    $fortress = Fortress::make()->id('example');
    $fortress->getConfirmPasswordFeature()->configure(routeAction: fn (): string => 'confirm');

    expect($fortress->getPasswordConfirmationMiddleware())->toBe(RequirePassword::class.':example');
});

test('middleware name can be customized', function () {
    $fortress = Fortress::make()->basic()->passwordConfirmation(middlewareName: 'custom.confirm');

    expect($fortress->getPasswordConfirmationMiddleware())->toBe('custom.confirm:auth.password.confirm');
});

test('configuring the password confirmation again keeps the middleware name', function () {
    $fortress = Fortress::make()->passwordConfirmation(middlewareName: 'custom.confirm')->basic();

    expect($fortress->getPasswordConfirmationMiddlewareName())->toBe('custom.confirm');
});

test('guardians middleware is told apart from laravels', function () {
    app('router')->aliasMiddleware('fortress.confirm', RequirePassword::class);

    expect(RequirePassword::matches(RequirePassword::class))->toBeTrue();
    expect(RequirePassword::matches('fortress.confirm'))->toBeTrue();
    expect(RequirePassword::matches('password.confirm'))->toBeFalse();
});

test('an alias of guardians middleware is given the fortress', function () {
    app('router')->aliasMiddleware('fortress.confirm', RequirePassword::class);
    $fortress = Fortress::make()->basic()->passwordConfirmation(middlewareName: 'fortress.confirm');

    expect($fortress->getPasswordConfirmationMiddleware())->toBe('fortress.confirm:default');
});

test('confirming for the default guard also satisfies laravels middleware', function () {
    Fortress::make()->basic()->markPasswordConfirmed(1234);

    expect(Session::get('auth.password_confirmed_at'))->toBe(1234);
});

test('confirming for another guard stays with that guard', function () {
    $default = Fortress::make()->basic();
    $admin = Fortress::make()->admin()->guard('admin');
    $user = $this->createUser();
    // The default guard last: actingAs() makes its guard the default one, and keeps it when given none.
    $this->actingAs($user, 'admin')->actingAs($user, 'web');

    $admin->markPasswordConfirmed();

    expect(Session::get('auth.password_confirmed_at'))->toBeNull();
    expect($admin->passwordWasRecentlyConfirmed())->toBeTrue();
    expect($default->passwordWasRecentlyConfirmed())->toBeFalse();
});

test('the confirmation of one user is not another users', function () {
    $this->actingAs($this->createUser());
    Guardian::markPasswordConfirmed();

    expect(Guardian::passwordWasRecentlyConfirmed())->toBeTrue();

    // Logged in to the same session another way, like by a link, without logging out.
    $this->actingAs($this->createUser());

    expect(Guardian::passwordWasRecentlyConfirmed())->toBeFalse();
    expect(Guardian::passwordConfirmationMethod())->toBeNull();
});

test('a confirmation marked without a user does not count for a guest', function () {
    Guardian::markPasswordConfirmed();

    expect(Guardian::passwordWasRecentlyConfirmed())->toBeFalse();
    expect(Guardian::passwordConfirmationMethod())->toBeNull();
});

test('with laravels middleware the confirmation of another guard is still not kept where it reads it', function () {
    $admin = Fortress::make()->admin()->guard('admin')->passwordConfirmation(middlewareName: 'password.confirm');

    $admin->markPasswordConfirmed();

    expect(Session::get('auth.password_confirmed_at'))->toBeNull();
});

test('a refused action is sent to confirm and back', function () {
    $response = Guardian::redirectToPasswordConfirmation(PasswordConfirmationException::invalid(), 'https://app.test/back');

    expect($response->getTargetUrl())->toContain('/confirm-password');
    expect(Session::get('url.intended'))->toBe('https://app.test/back');
});

test('without the page the refusal is rethrown', function () {
    $exception = PasswordConfirmationException::invalid();

    try {
        Fortress::make()->id('example')->redirectToPasswordConfirmation($exception, '/back');
        $this->fail('The exception was not rethrown.');
    } catch (PasswordConfirmationException $thrown) {
        expect($thrown)->toBe($exception);
    }

    expect(Session::get('url.intended'))->toBeNull();
});

test('the password counts as recently confirmed only within the timeout', function (mixed $confirmedAt, bool $recent) {
    config(['auth.password_timeout' => 10800]);
    $this->actingAs($user = $this->createUser());

    if ($confirmedAt !== null) {
        session()->put('guardian.guard.web.password-confirmation', ['at' => is_callable($confirmedAt) ? $confirmedAt() : $confirmedAt, 'method' => 'password', 'user' => (string) $user->getKey()]);
    }

    expect(Guardian::passwordWasRecentlyConfirmed())->toBe($recent);
})->with([
    'never confirmed' => [null, false],
    'a value that is not a timestamp' => ['yesterday', false],
    'confirmed a moment ago' => [fn (): int => time() - 60, true],
    'confirmed as a numeric string' => [fn (): string => (string) (time() - 60), true],
    'confirmed longer ago than the timeout' => [fn (): int => time() - 10801, false],
]);

test('a shorter timeout can be asked for', function () {
    config(['auth.password_timeout' => 10800]);
    $this->actingAs($this->createUser());

    Guardian::markPasswordConfirmed(time() - 600);

    expect(Guardian::passwordWasRecentlyConfirmed())->toBeTrue();
    expect(Guardian::passwordWasRecentlyConfirmed(300))->toBeFalse();
    expect(Guardian::passwordWasRecentlyConfirmed(900))->toBeTrue();
});

test('the password timeout of the application is used', function () {
    config(['auth.password_timeout' => 300]);
    $this->actingAs($this->createUser());

    Guardian::markPasswordConfirmed(time() - 600);

    expect(Guardian::passwordWasRecentlyConfirmed())->toBeFalse();
});

it('tells how the password was confirmed', function () {
    $this->actingAs($user = $this->createUser());

    expect(Guardian::passwordConfirmationMethod())->toBeNull();

    Guardian::markPasswordConfirmed();
    expect(Guardian::passwordConfirmationMethod())->toBe('password');

    Guardian::markPasswordConfirmed(method: 'passkey');
    expect(Guardian::passwordConfirmationMethod())->toBe('passkey');

    session()->put('guardian.guard.web.password-confirmation', ['at' => time() - config('auth.password_timeout', 10800) - 1, 'method' => 'passkey', 'user' => (string) $user->getKey()]);
    expect(Guardian::passwordConfirmationMethod())->toBeNull();
});

test('a confirmation without its way was made with the password', function () {
    $this->actingAs($user = $this->createUser());
    session()->put('guardian.guard.web.password-confirmation', ['at' => time(), 'user' => (string) $user->getKey()]);

    expect(Guardian::passwordConfirmationMethod())->toBe('password');
});
