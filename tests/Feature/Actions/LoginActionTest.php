<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Contracts\FortressUser;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Exceptions\LoginException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlowResult;
use Datalogix\Guardian\Testing\Fixtures\BareGuard;
use Datalogix\Guardian\Testing\Fixtures\RecordingTimebox;
use Illuminate\Auth\Events\Attempting;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Validated;
use Illuminate\Auth\GenericUser;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter as RateLimiterFacade;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Timebox;
use Mockery;

test('valid credentials authenticate the user', function () {
    $user = $this->createUser(['password' => Hash::make('correct-password')]);

    $result = app(Login::class)(['identifier' => $user->email, 'password' => 'correct-password']);

    expect($result)->toEqual(PostAuthenticationFlowResult::authenticated());
    expect(Guardian::isAuthenticated())->toBeTrue();
    expect(Guardian::user()->is($user))->toBeTrue();
});

test('the password confirmed by one user is not kept for another logging in to the session', function () {
    $first = $this->createUser(['password' => Hash::make('correct-password')]);
    $second = $this->createUser(['password' => Hash::make('correct-password')]);

    $this->actingAs($first);
    Session::put('auth.password_confirmed_at', time());

    app(Login::class)(['identifier' => $first->email, 'password' => 'correct-password']);
    expect(Session::has('auth.password_confirmed_at'))->toBeTrue('The same user keeps it.');

    app(Login::class)(['identifier' => $second->email, 'password' => 'correct-password']);
    expect(Session::has('auth.password_confirmed_at'))->toBeFalse();
});

test('wrong credentials are refused alike', function (array $credentials) {
    $this->createUser(['email' => 'jane@example.com', 'password' => Hash::make('correct-password')]);

    expect(fn () => app(Login::class)($credentials))
        ->toThrow(LoginException::class, LoginException::invalid()->getMessage());
})->with([
    'a wrong password' => [['identifier' => 'jane@example.com', 'password' => 'wrong-password']],
    'an unknown identifier' => [['identifier' => 'nobody@example.com', 'password' => 'correct-password']],
    'no fields' => [[]],
]);

test('an unknown user checks a password like a known one', function () {
    $hash = Mockery::mock(app('hash'));
    $hash->shouldReceive('make')->once()->passthru();
    $hash->shouldNotReceive('check');
    Hash::swap($hash);

    expect(fn () => app(Login::class)(['identifier' => 'nobody@example.com', 'password' => 'whatever']))
        ->toThrow(LoginException::class);
});

test('user that cannot access the fortress is rejected', function () {
    $user = $this->createUser(['password' => Hash::make('secret'), 'can_access' => false]);

    expect(fn () => app(Login::class)(['identifier' => $user->email, 'password' => 'secret']))
        ->toThrow(LoginException::class, LoginException::cannotAccess()->getMessage());
});

test('a user kept out who types the right password uses up no limit', function () {
    $user = $this->createUser(['password' => Hash::make('secret'), 'can_access' => false]);

    // Past both the limit of the identifier and that of the address.
    for ($i = 0; $i <= Guardian::getLoginFeature()->getMaxAttempts() * Login::IP_ATTEMPTS_MULTIPLIER; $i++) {
        expect(fn () => app(Login::class)(['identifier' => $user->email, 'password' => 'secret']))
            ->toThrow(LoginException::class, LoginException::cannotAccess()->getMessage());
    }
});

test('dispatches auth lifecycle events', function () {
    Event::fake([Attempting::class, Validated::class]);

    $user = $this->createUser(['password' => Hash::make('secret')]);

    app(Login::class)(['identifier' => $user->email, 'password' => 'secret']);

    Event::assertDispatched(Attempting::class, fn (Attempting $event): bool => $event->guard === 'web' && $event->credentials['email'] === $user->email);
    Event::assertDispatched(Validated::class, fn (Validated $event) => $event->user->is($user));
});

// Like Laravel's own guard: an unknown identifier fails without a user.
test('a failed login dispatches failed', function (string $identifier, bool $withTheUser) {
    Event::fake([Failed::class]);
    $user = $this->createUser(['email' => 'jane@example.com', 'password' => Hash::make('secret')]);

    try {
        app(Login::class)(['identifier' => $identifier, 'password' => 'wrong']);
        $this->fail('The login passed.');
    } catch (LoginException) {
    }

    Event::assertDispatched(Failed::class, fn (Failed $event): bool => $event->guard === 'web'
        && ($withTheUser ? $event->user?->is($user) : $event->user === null));
})->with([
    'a wrong password' => ['jane@example.com', true],
    'an unknown identifier' => ['nobody@example.com', false],
]);

test('one address cannot try a password on many identifiers', function () {
    $maxAttempts = Guardian::getLoginFeature()->getMaxAttempts();

    for ($i = 0; $i < $maxAttempts * Login::IP_ATTEMPTS_MULTIPLIER; $i++) {
        try {
            app(Login::class)(['identifier' => "user{$i}@example.com", 'password' => 'Summer2026!']);
        } catch (LoginException $exception) {
            expect($exception->getMessage())->toBe(LoginException::invalid()->getMessage());
        }
    }

    $this->expectRateLimited(LoginException::class);

    app(Login::class)(['identifier' => 'another@example.com', 'password' => 'Summer2026!']);
});

test('successful login clears the rate limiter', function () {
    $user = $this->createUser(['password' => Hash::make('secret')]);
    $wrongUntilTheLimit = function () use ($user): void {
        for ($i = 1; $i < Guardian::getLoginFeature()->getMaxAttempts(); $i++) {
            try {
                app(Login::class)(['identifier' => $user->email, 'password' => 'wrong']);
            } catch (LoginException) {
            }
        }
    };

    $wrongUntilTheLimit();
    app(Login::class)(['identifier' => $user->email, 'password' => 'secret']);
    $this->app['auth']->guard()->logout();

    // Without the limit cleared, these would reach it.
    $wrongUntilTheLimit();
    app(Login::class)(['identifier' => $user->email, 'password' => 'secret']);

    $this->assertAuthenticatedAs($user);
});

test('successful logins do not count toward the limit of the address', function () {
    $user = $this->createUser(['password' => Hash::make('secret')]);

    for ($i = 0; $i <= Guardian::getLoginFeature()->getMaxAttempts() * Login::IP_ATTEMPTS_MULTIPLIER; $i++) {
        app(Login::class)(['identifier' => $user->email, 'password' => 'secret']);
        $this->app['auth']->guard()->logout();
    }

    app(Login::class)(['identifier' => $user->email, 'password' => 'secret']);

    $this->assertAuthenticatedAs($user);
});

test('a successful login does not give back the failures of the address', function () {
    $user = $this->createUser(['password' => Hash::make('secret')]);
    $maxAttempts = Guardian::getLoginFeature()->getMaxAttempts();

    for ($i = 0; $i < $maxAttempts * Login::IP_ATTEMPTS_MULTIPLIER; $i++) {
        if ($i % $maxAttempts === 0) {
            app(Login::class)(['identifier' => $user->email, 'password' => 'secret']);
            $this->app['auth']->guard()->logout();
        }

        try {
            app(Login::class)(['identifier' => "user{$i}@example.com", 'password' => 'Summer2026!']);
        } catch (LoginException) {
        }
    }

    $this->expectRateLimited(LoginException::class);

    app(Login::class)(['identifier' => 'another@example.com', 'password' => 'Summer2026!']);
});

test('a successful login gives back nothing once the limit of the address expired', function () {
    $user = $this->createUser(['password' => Hash::make('secret')]);
    $maxAttempts = Guardian::getLoginFeature()->getMaxAttempts();
    // As if the window of the address ended while the password was checked.
    Event::listen(Attempting::class, fn () => Cache::flush());

    app(Login::class)(['identifier' => $user->email, 'password' => 'secret']);
    $this->app['auth']->guard()->logout();
    Event::forget(Attempting::class);

    for ($i = 0; $i < $maxAttempts * Login::IP_ATTEMPTS_MULTIPLIER; $i++) {
        try {
            app(Login::class)(['identifier' => "user{$i}@example.com", 'password' => 'Summer2026!']);
        } catch (LoginException $exception) {
            expect($exception->getMessage())->toBe(LoginException::invalid()->getMessage());
        }
    }

    $this->expectRateLimited(LoginException::class);

    app(Login::class)(['identifier' => 'another@example.com', 'password' => 'Summer2026!']);
});

test('a successful login leaves the address at zero when its window ends while giving the attempt back', function () {
    $user = $this->createUser(['password' => Hash::make('secret')]);
    // As if the window ended between reading the attempts and giving one back.
    $limiter = new class(app('cache')->driver()) extends RateLimiter
    {
        public ?string $key = null;

        public function decrement($key, $decaySeconds = 60, $amount = 1)
        {
            $this->clear($this->key = $key);

            return parent::decrement($key, $decaySeconds, $amount);
        }
    };
    RateLimiterFacade::swap($limiter);

    app(Login::class)(['identifier' => $user->email, 'password' => 'secret']);

    expect($limiter->key)->not->toBeNull();
    expect($limiter->attempts($limiter->key))->toBe(0);
});

test('a wrong password is recorded after the response', function () {
    $this->withDefer();
    Event::fake([AccountEventRecorded::class]);
    $user = $this->createUser(['password' => Hash::make('secret')]);

    try {
        app(Login::class)(['identifier' => $user->email, 'password' => 'wrong']);
    } catch (LoginException) {
    }

    Event::assertNotDispatched(AccountEventRecorded::class);

    app(DeferredCallbackCollection::class)->invoke();

    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event): bool => $event->type === AccountEvent::LoginFailed && $event->user->is($user));
});

test('the attempt that locks an identifier out is recorded once after the response', function () {
    $this->withDefer();
    Event::fake([AccountEventRecorded::class]);
    $user = $this->createUser(['password' => Hash::make('secret')]);

    // Two attempts past the limit: only the one that starts the lockout is recorded.
    for ($i = 0; $i <= Guardian::getLoginFeature()->getMaxAttempts() + 1; $i++) {
        try {
            app(Login::class)(['identifier' => $user->email, 'password' => 'wrong']);
        } catch (LoginException) {
        }
    }

    Event::assertNotDispatched(AccountEventRecorded::class);

    app(DeferredCallbackCollection::class)->invoke();

    expect($this->recordedAccountEvents(AccountEvent::LockedOut, $user))->toHaveCount(1);
});

test('locking out a made-up identifier records nothing', function () {
    $this->withDefer();
    Exceptions::fake();
    Event::fake([AccountEventRecorded::class]);

    for ($i = 0; $i <= Guardian::getLoginFeature()->getMaxAttempts(); $i++) {
        try {
            app(Login::class)(['identifier' => 'nobody@example.com', 'password' => 'wrong']);
        } catch (LoginException) {
        }
    }

    app(DeferredCallbackCollection::class)->invoke();

    Event::assertNotDispatched(AccountEventRecorded::class);
    Exceptions::assertNothingReported();
});

test('the attempt that locks an identifier out looks the account up only after the response', function () {
    $this->withDefer();
    $user = $this->createUser(['password' => Hash::make('secret')]);

    for ($i = 0; $i < Guardian::getLoginFeature()->getMaxAttempts(); $i++) {
        try {
            app(Login::class)(['identifier' => $user->email, 'password' => 'wrong']);
        } catch (LoginException) {
        }
    }

    DB::enableQueryLog();

    try {
        app(Login::class)(['identifier' => $user->email, 'password' => 'wrong']);
    } catch (LoginException) {
    }

    expect(DB::getQueryLog())->toBeEmpty();
});

test('a right password returns before the timebox ends', function () {
    $timebox = new RecordingTimebox;
    $this->app->instance(Timebox::class, $timebox);
    $user = $this->createUser(['password' => Hash::make('secret')]);

    try {
        app(Login::class)(['identifier' => $user->email, 'password' => 'wrong']);
    } catch (LoginException) {
    }

    app(Login::class)(['identifier' => $user->email, 'password' => 'secret']);

    expect($timebox->earlyReturns)->toBe([false, true]);
});

test('a right password of a user kept out waits like a wrong one', function () {
    $timebox = new RecordingTimebox;
    $this->app->instance(Timebox::class, $timebox);
    $user = $this->createUser(['password' => Hash::make('secret'), 'can_access' => false]);

    try {
        app(Login::class)(['identifier' => $user->email, 'password' => 'secret']);
        $this->fail('A user kept out logged in.');
    } catch (LoginException) {
    }

    expect($timebox->earlyReturns)->toBe([false]);
});

test('a password hashed with older options is hashed again', function () {
    $user = $this->createUser();
    // Past the model's "hashed" cast, which refuses a hash of other options.
    DB::table('users')->where('id', $user->id)->update(['password' => Hash::make('secret', ['rounds' => 5])]);

    app(Login::class)(['identifier' => $user->email, 'password' => 'secret']);

    expect(Hash::needsRehash($user->fresh()->password))->toBeFalse();
    expect(Hash::check('secret', $user->fresh()->password))->toBeTrue();
});

test('a user the fortress keeps out is refused even without a model', function () {
    $blocked = new class(['id' => 1, 'email' => 'blocked@example.com', 'password' => 'x']) extends GenericUser implements FortressUser
    {
        public function canAccessFortress(Fortress $fortress): bool
        {
            return false;
        }
    };

    Auth::provider('blocked', fn (): UserProvider => new class($blocked) implements UserProvider
    {
        public function __construct(protected Authenticatable $user) {}

        public function retrieveById($identifier)
        {
            return $this->user;
        }

        public function retrieveByToken($identifier, $token)
        {
            return null;
        }

        public function updateRememberToken(Authenticatable $user, $token): void {}

        public function retrieveByCredentials(array $credentials)
        {
            return $this->user;
        }

        public function validateCredentials(Authenticatable $user, array $credentials)
        {
            return true;
        }

        public function rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false): void {}
    });
    config(['auth.providers.blocked' => ['driver' => 'blocked'], 'auth.guards.web.provider' => 'blocked']);
    Auth::forgetGuards();

    try {
        app(Login::class)(['identifier' => 'blocked@example.com', 'password' => 'whatever']);
        $this->fail('The user was logged in.');
    } catch (LoginException $exception) {
        expect($exception->errors())->toBe(LoginException::cannotAccess()->errors());
    }

    expect(Guardian::isAuthenticated())->toBeFalse();
});

test('rules use the identifier validation', function () {
    expect(Login::rules())->toBe(['identifier' => Identifier::Email->rules(), 'password' => ['required', 'string']]);

    Guardian::getDefaultFortress()->identifierType(Identifier::Username);

    expect(Login::rules()['identifier'])->toBe(Identifier::Username->rules());
});

test('login fails gracefully when the guard cannot resolve a provider', function () {
    Auth::extend('bare', fn (): BareGuard => new BareGuard);
    config(['auth.guards.bare' => ['driver' => 'bare']]);

    $fortress = Fortress::make()->basic('bare-fortress')->guard('bare');
    Guardian::setCurrentFortress($fortress);

    // retrieveUser() turns the exception into "no match".
    expect(fn () => app(Login::class)(['identifier' => 'someone@example.com', 'password' => 'whatever']))
        ->toThrow(LoginException::class, LoginException::invalid()->getMessage());
});

test('a plugin hears of a password verified on logging in', function () {
    $user = $this->createUser(['password' => Hash::make('secret123')]);
    $verified = null;
    Guardian::getDefaultFortress()->passwordVerified('verified', function (Model $user, string $password) use (&$verified): void {
        $verified = [$user->getKey(), $password];
    });

    app(Login::class)(['identifier' => $user->email, 'password' => 'secret123']);

    expect($verified)->toBe([$user->getKey(), 'secret123']);
});

test('a plugin does not hear of a wrong password or a user kept out', function () {
    $verified = [];
    Guardian::getDefaultFortress()->passwordVerified('verified', function (Model $user) use (&$verified): void {
        $verified[] = $user->getKey();
    });
    $user = $this->createUser(['password' => Hash::make('secret123')]);
    $keptOut = $this->createUser(['password' => Hash::make('secret123'), 'can_access' => false]);

    foreach ([[$user, 'wrong-password'], [$keptOut, 'secret123']] as [$who, $password]) {
        try {
            app(Login::class)(['identifier' => $who->email, 'password' => $password]);
            $this->fail('The login passed.');
        } catch (LoginException) {
        }
    }

    expect($verified)->toBe([]);
});
