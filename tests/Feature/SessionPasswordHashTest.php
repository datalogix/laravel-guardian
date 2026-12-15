<?php

namespace Datalogix\Guardian\Tests\Feature;

use BadMethodCallException;
use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Flow\LoginAttempt;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Datalogix\Guardian\Testing\Fixtures\ProviderlessGuard;
use Illuminate\Auth\GenericUser;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Traits\Macroable;

test('the password hash of a session is still recognized after the key is rotated', function () {
    app(Login::class)(['identifier' => $this->createUser()->email, 'password' => 'password']);
    Auth::forgetGuards();

    // Made before the rotation: Laravel's own password hash of the session uses the key of the guard.
    Auth::guard();
    config(['app.previous_keys' => [config('app.key')], 'app.key' => 'base64:'.base64_encode(random_bytes(32))]);

    $this->get(Guardian::getConfirmPasswordFeature()->getUrl())->assertOk();
});

test('nothing is stored for a user without a password', function () {
    Guardian::getCurrentOrDefaultFortress()->storeSessionPasswordHash(new GenericUser(['id' => 1, 'password' => '']));

    expect(session()->has('password_hash_'.Guardian::getGuard()))->toBeFalse();
});

test('a guard without hash password for cookie stores the hash itself', function () {
    // Like the SessionGuard of Laravel 12 before hashPasswordForCookie().
    Auth::extend('legacy', fn ($app, $name, array $config): SessionGuard => new class($name, Auth::createUserProvider($config['provider']), $app['session.store']) extends SessionGuard
    {
        public function hashPasswordForCookie($passwordHash): void
        {
            throw new BadMethodCallException;
        }
    });
    config(['auth.guards.legacy' => ['driver' => 'legacy', 'provider' => 'users']]);
    Guardian::setCurrentFortress(Fortress::make()->basic('legacy')->guard('legacy'));

    $user = $this->createUser();
    Guardian::getCurrentOrDefaultFortress()->storeSessionPasswordHash($user);

    expect(session('password_hash_legacy'))->toBe($user->getAuthPassword());
});

test('a guard given hash password for cookie as a macro stores what the macro returns', function () {
    $guard = new class extends ProviderlessGuard
    {
        use Macroable;
    };
    $guard::macro('hashPasswordForCookie', fn (string $passwordHash): string => 'hashed:'.$passwordHash);
    Auth::extend('macro', fn (): ProviderlessGuard => $guard);
    config(['auth.guards.macro' => ['driver' => 'macro']]);
    Guardian::setCurrentFortress(Fortress::make()->basic('macro')->guard('macro'));

    $user = $this->createUser();
    Guardian::getCurrentOrDefaultFortress()->storeSessionPasswordHash($user);

    expect(session('password_hash_macro'))->toBe('hashed:'.$user->getAuthPassword());
});

test('logging in keeps the password hash for a guard that does not', function () {
    Auth::extend('bare', fn ($app, $name, array $config): SessionGuard => new class($name, Auth::createUserProvider($config['provider']), $app['session.store']) extends SessionGuard
    {
        public function login(Authenticatable $user, $remember = false): void
        {
            $this->updateSession($user->getAuthIdentifier());
            $this->setUser($user);
        }
    });
    config(['auth.guards.bare' => ['driver' => 'bare', 'provider' => 'users']]);
    Guardian::setCurrentFortress($fortress = Fortress::make()->basic('bare')->guard('bare'));
    $user = $this->createUser();

    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($user), fortress: $fortress);

    expect(session('password_hash_bare'))->toBe(Auth::guard('bare')->hashPasswordForCookie($user->getAuthPassword()));
});
