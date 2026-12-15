<?php

namespace Datalogix\Guardian\Tests\Feature\Auth;

use Closure;
use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Actions\ResetPassword;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Exceptions\LoginConfigurationException;
use Datalogix\Guardian\Exceptions\LoginException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Listeners\ClearAccountLoginFailures;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Datalogix\Guardian\Support\Security\AccountLoginLimiter;
use Datalogix\Guardian\Testing\Fixtures\Actions\ChangePassword;
use Datalogix\Guardian\Testing\Fixtures\Admin;
use Datalogix\Guardian\Testing\Fixtures\User;
use Datalogix\Guardian\Tests\Concerns\FailsLoginsFromManyAddresses;
use Illuminate\Auth\Events\Attempting;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\GenericUser;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Defer\DeferredCallback;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(FailsLoginsFromManyAddresses::class);

defineEnvironment(function ($app) {
    $app['config']->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => Admin::class]);
    $app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'admins']);
    $app['config']->set('auth.passwords.admins', ['provider' => 'admins', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 0]);
    // A session guard whose provider has no model.
    $app['config']->set('auth.providers.rows', ['driver' => 'database', 'table' => 'users']);
    $app['config']->set('auth.guards.rows', ['driver' => 'session', 'provider' => 'rows']);
    $app['config']->set('auth.passwords.rows', ['provider' => 'rows', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 0]);

    $this->withFortresses(fn (): array => [Fortress::make()->basic()->login(maxAttemptsPerAccount: 3)]);
});

beforeEach(function () {
    Event::fake([AccountEventRecorded::class]);
});

test('failures from every address pause the account and tell its user once', function () {
    $user = $this->createUser(['email' => 'jane@example.com', 'password' => Hash::make('secret123')]);
    $this->failFromManyAddresses('jane@example.com', 5);

    try {
        app(Login::class)(['identifier' => 'jane@example.com', 'password' => 'secret123']);
        $this->fail('The paused account logged in.');
    } catch (LoginException $exception) {
        expect($exception->getMessage())->toMatch($this->pausedPattern());
    }

    $this->assertGuest();
    expect($this->loginPauses())->toHaveCount(1);
    expect($this->loginPauses()[0]->user->is($user))->toBeTrue();
    expect($this->loginPauses()[0]->details)->toBe(['count' => 3, 'decay_seconds' => 3600]);
    expect($this->recordedAccountEvents(AccountEvent::LockedOut, $user, ['per_account' => true]))->toHaveCount(1);
});

test('the pause is recorded after the response, even an error one', function () {
    $this->withDefer();
    $user = $this->createUser(['email' => 'jane@example.com']);

    $this->failFromManyAddresses('jane@example.com', 3);

    expect($this->loginPauses())->toBeEmpty();

    // What InvokeDeferredCallbacks runs after a response of 400 or more.
    app(DeferredCallbackCollection::class)->invokeWhen(fn (DeferredCallback $callback): bool => $callback->always);

    expect($this->recordedAccountEvents(AccountEvent::LoginPaused, $user))->toHaveCount(1);
});

test('a login counts against two keys whether or not the account exists', function () {
    $keys = fn (?Authenticatable $user) => app(AccountLoginLimiter::class)->keys(Guardian::getDefaultFortress(), 'jane@example.com', $user);

    expect($keys(null))->toHaveCount(2);
    expect($keys($this->createUser(['email' => 'jane@example.com'])))->toHaveCount(2);
    expect($keys(User::first())[1])->not->toBe($keys(null)[1]);
});

test('the attempt counts against the account before the password is checked', function () {
    $user = $this->createUser(['email' => 'jane@example.com']);
    $accountKey = app(AccountLoginLimiter::class)->keys(Guardian::getDefaultFortress(), 'jane@example.com', $user)[1];
    $counted = null;

    // Concurrent attempts see each other: none of them can slip under the limit.
    Event::listen(Attempting::class, function () use ($accountKey, &$counted): void {
        $counted = RateLimiter::attempts($accountKey);
    });

    $this->failFromManyAddresses('jane@example.com', 1);

    expect($counted)->toBe(1);
});

test('the pause fires the lockout event', function () {
    Event::fake([Lockout::class]);
    $this->createUser(['email' => 'jane@example.com']);

    $this->failFromManyAddresses('jane@example.com', 4);

    // Once reaching the limit, once refusing the fourth attempt.
    Event::assertDispatchedTimes(Lockout::class, 2);
});

test('resetting the password ends the pause', function () {
    $user = $this->createUser(['email' => 'jane@example.com']);
    $this->failFromManyAddresses('jane@example.com', 3);

    app(ResetPassword::class)([
        'token' => Password::broker()->createToken($user),
        'identifier' => 'jane@example.com',
        'password' => 'Chosen-password-1',
        'password_confirmation' => 'Chosen-password-1',
    ]);

    app(Login::class)(['identifier' => 'jane@example.com', 'password' => 'Chosen-password-1']);
    $this->assertAuthenticatedAs($user);
});

test('a new password of a user without an identifier leaves the failures of an empty one', function () {
    $limiter = app(AccountLoginLimiter::class);
    $key = $limiter->keys(Guardian::getDefaultFortress(), '')[0];
    RateLimiter::hit($key, 3600);

    $user = $this->createUser();
    $user->email = null;
    $limiter->clearAllFailures($user);

    expect(RateLimiter::attempts($key))->toBe(1);
});

test('a reset clears the pause once though it tells of two events', function () {
    $user = $this->createUser(['email' => 'jane@example.com']);
    $limiter = new class extends AccountLoginLimiter
    {
        public int $clears = 0;

        public function clearAllFailures(Model&Authenticatable $user): void
        {
            $this->clears++;
            parent::clearAllFailures($user);
        }
    };
    $this->app->instance(AccountLoginLimiter::class, $limiter);
    $this->app->forgetScopedInstances();

    app(ResetPassword::class)([
        'token' => Password::broker()->createToken($user),
        'identifier' => 'jane@example.com',
        'password' => 'Chosen-password-1',
        'password_confirmation' => 'Chosen-password-1',
    ]);

    expect($limiter->clears)->toBe(1);
});

test('a reset of a user that is no model has no pause to clear', function () {
    $limiter = new class extends AccountLoginLimiter
    {
        public int $clears = 0;

        public function clearAllFailures(Model&Authenticatable $user): void
        {
            $this->clears++;
        }
    };

    (new ClearAccountLoginFailures($limiter))->handle(new PasswordReset(new GenericUser(['id' => 1])));

    expect($limiter->clears)->toBe(0);
});

test('each change of the password in one process ends the pause', function () {
    $user = $this->createUser(['email' => 'jane@example.com']);

    $this->failFromManyAddresses('jane@example.com', 3);
    app(ChangePassword::class)($user, 'Chosen-password-1');
    $this->failFromManyAddresses('jane@example.com', 3);
    app(ChangePassword::class)($user, 'Chosen-password-2');

    app(Login::class)(['identifier' => 'jane@example.com', 'password' => 'Chosen-password-2']);
    $this->assertAuthenticatedAs($user);
});

test('logging in clears the failures', function () {
    $user = $this->createUser(['email' => 'jane@example.com', 'password' => Hash::make('secret123')]);

    $this->failFromManyAddresses('jane@example.com', 2);
    app(Login::class)(['identifier' => 'jane@example.com', 'password' => 'secret123']);
    Guardian::auth()->logout();

    $this->failFromManyAddresses('jane@example.com', 2);
    app(Login::class)(['identifier' => 'jane@example.com', 'password' => 'secret123']);

    $this->assertAuthenticatedAs($user);
});

test('a user kept out who types the right password clears the failures', function () {
    $this->createUser(['email' => 'jane@example.com', 'password' => Hash::make('secret123'), 'can_access' => false]);
    $rightPassword = fn () => app(Login::class)(['identifier' => 'jane@example.com', 'password' => 'secret123']);

    $this->failFromManyAddresses('jane@example.com', 2);
    expect($rightPassword)->toThrow(LoginException::class, LoginException::cannotAccess()->getMessage());

    // Without the failures cleared, these would pause the account.
    $this->failFromManyAddresses('jane@example.com', 2);
    expect($rightPassword)->toThrow(LoginException::class, LoginException::cannotAccess()->getMessage());
});

test('made up logins are paused alike', function () {
    $this->failFromManyAddresses('nobody@example.com', 3);

    try {
        app(Login::class)(['identifier' => 'nobody@example.com', 'password' => 'wrong-password']);
        $this->fail('The limit did not hold.');
    } catch (LoginException $exception) {
        expect($exception->getMessage())->toMatch($this->pausedPattern());
    }

    expect($this->loginPauses())->toBeEmpty();
});

test('every spelling the database finds counts against the same account', function () {
    $this->createUser(['email' => 'jane@example.com']);

    // Like a collation that finds "jane+x@" for "jane@": folding keeps them apart, so only the account joins them.
    findUsersBy(fn (string $email): string => str_replace('+x', '', $email));

    $this->failFromManyAddresses('jane+x@example.com', 2);
    $this->failFromManyAddresses('jane@example.com', 1);

    // The third attempt as "jane+x@" stays under the limit of that spelling, but not of the account.
    $this->expectAccountPaused();

    app(Login::class)(['identifier' => 'jane+x@example.com', 'password' => 'wrong-password']);
});

test('failures in spellings folded apart still tell the user once', function () {
    $user = $this->createUser(['email' => 'jane@example.com']);

    // Like a collation that finds "jane+x@" for "jane@": each spelling has its own login key, but the account one.
    findUsersBy(fn (string $email): string => str_replace('+x', '', $email));

    $this->failFromManyAddresses('jane@example.com', 1);
    $this->failFromManyAddresses('jane+x@example.com', 1);
    $this->failFromManyAddresses('jane@example.com', 1);

    expect($this->recordedAccountEvents(AccountEvent::LoginPaused, $user))->toHaveCount(1);
});

test('a made up login in letters with no ascii form leaves another account alone', function () {
    $user = $this->createUser(['email' => '李明华@example.com', 'password' => Hash::make('secret123')]);

    $this->failFromManyAddresses('王小明@example.com', 3);

    app(Login::class)(['identifier' => '李明华@example.com', 'password' => 'secret123']);

    $this->assertAuthenticatedAs($user);
});

test('the pause answers alike whether or not the account exists', function () {
    $this->createUser(['email' => 'john@example.com']);

    $messages = [];

    // SQLite tells accents apart: "jöhn@" finds nobody, but counts against "john@" all the same.
    foreach (['john@example.com', 'jane@example.com'] as $login) {
        $this->failFromManyAddresses(str_replace('o', 'ö', str_replace('a', 'ä', $login)), 3);

        try {
            app(Login::class)(['identifier' => $login, 'password' => 'wrong-password']);
            $this->fail("The pause did not hold for {$login}.");
        } catch (LoginException $exception) {
            $messages[] = $exception->getMessage();
        }
    }

    expect($messages[0])->toMatch($this->pausedPattern());
    expect($messages[1])->toBe($messages[0]);
});

test('a limit per account of no attempts turns it off', function (int $max) {
    expect(Fortress::make()->login(maxAttemptsPerAccount: 3)->login(maxAttemptsPerAccount: $max)->getLoginSettings()->maxAttemptsPerAccount)->toBeFalse();
})->with([0, -1]);

test('the window is at least a second', function () {
    expect(Fortress::make()->login(accountDecaySeconds: 1)->getLoginSettings()->accountDecaySeconds)->toBe(1);

    expect(fn (): Fortress => Fortress::make()->id('app')->login(accountDecaySeconds: 0))
        ->toThrow(LoginConfigurationException::class, LoginConfigurationException::invalidAccountDecay('app', 0)->getMessage());
});

/**
 * Binds a login that looks the user up by the e-mail $email gives, like a collation matching other spellings.
 *
 * @param  Closure(string): string  $email
 */
function findUsersBy(Closure $email): void
{
    app()->bind(Login::class, fn ($app): Login => new class($email, $app->make(PostAuthenticationFlow::class), $app->make(AccountLoginLimiter::class)) extends Login
    {
        /**
         * @param  Closure(string): string  $email
         */
        public function __construct(private readonly Closure $email, PostAuthenticationFlow $postAuthenticationFlow, AccountLoginLimiter $accountLoginLimiter)
        {
            parent::__construct($postAuthenticationFlow, $accountLoginLimiter);
        }

        protected function retrieveUser(Fortress $fortress, array $credentials): ?Authenticatable
        {
            return parent::retrieveUser($fortress, [...$credentials, 'email' => ($this->email)($credentials['email'])]);
        }
    });
}
