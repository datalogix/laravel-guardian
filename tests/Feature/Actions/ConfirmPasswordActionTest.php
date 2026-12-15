<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\ConfirmPassword;
use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\ProviderlessGuard;
use Datalogix\Guardian\Testing\Fixtures\RecordingTimebox;
use Datalogix\Guardian\Testing\Fixtures\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Timebox;
use Illuminate\Validation\Rules\Password;

function exhaustConfirmationAttempts(?int $attempts = null): void
{
    for ($i = 0; $i < ($attempts ?? Guardian::getConfirmPasswordFeature()->getMaxAttempts()); $i++) {
        try {
            app(ConfirmPassword::class)(['password' => 'wrong']);
        } catch (PasswordConfirmationException) {
        }
    }
}

it('confirms a correct password', function () {
    $user = $this->createUser(['password' => Hash::make('secret')]);
    $this->actingAs($user);

    app(ConfirmPassword::class)(['password' => 'secret']);

    expect(Guardian::passwordWasRecentlyConfirmed())->toBeTrue();
});

it('rejects an incorrect password', function () {
    $user = $this->createUser(['password' => Hash::make('secret')]);
    $this->actingAs($user);

    expect(fn () => app(ConfirmPassword::class)(['password' => 'wrong']))
        ->toThrow(PasswordConfirmationException::class, PasswordConfirmationException::invalid()->getMessage());
});

test('the password of another record with the same identifier is not accepted', function () {
    $user = $this->createUser(['email' => 'me@example.com', 'password' => Hash::make('mine')]);
    $this->actingAs($user);
    // The logged-in user still reads me@example.com, which now belongs to someone else.
    User::query()->whereKey($user->getKey())->update(['email' => 'moved@example.com']);
    $this->createUser(['email' => 'me@example.com', 'password' => Hash::make('theirs')]);

    try {
        app(ConfirmPassword::class)(['password' => 'theirs']);
        $this->fail('The password of another record confirmed it.');
    } catch (PasswordConfirmationException) {
    }

    app(ConfirmPassword::class)(['password' => 'mine']);

    expect(Guardian::passwordWasRecentlyConfirmed())->toBeTrue();
});

it('throws when there is no authenticated user', function () {
    expect(fn () => app(ConfirmPassword::class)(['password' => 'secret']))
        ->toThrow(PasswordConfirmationException::class, PasswordConfirmationException::invalid()->getMessage());
});

test('the limit follows the user whatever the ip', function () {
    $user = $this->createUser(['password' => Hash::make('secret')]);
    $this->actingAs($user);

    exhaustConfirmationAttempts();

    $this->app['request']->server->set('REMOTE_ADDR', '10.0.0.9');

    try {
        app(ConfirmPassword::class)(['password' => 'secret']);
        $this->fail('Another IP got around the limit of the user.');
    } catch (PasswordConfirmationException $exception) {
        expect($exception->getMessage())->toMatch($this->rateLimitedPattern(PasswordConfirmationException::class));
    }
});

test('another user keeps attempts of their own', function () {
    $this->actingAs($this->createUser(['password' => Hash::make('secret')]));
    exhaustConfirmationAttempts();

    $this->actingAs($this->createUser(['password' => Hash::make('secret')]));
    app(ConfirmPassword::class)(['password' => 'secret']);

    expect(Guardian::passwordWasRecentlyConfirmed())->toBeTrue();
});

test('a confirmed password clears the failed attempts', function () {
    $user = $this->createUser(['password' => Hash::make('secret')]);
    $this->actingAs($user);
    for ($round = 0; $round < 2; $round++) {
        exhaustConfirmationAttempts(Guardian::getConfirmPasswordFeature()->getMaxAttempts() - 1);

        app(ConfirmPassword::class)(['password' => 'secret']);
    }

    expect(Guardian::passwordWasRecentlyConfirmed())->toBeTrue();
});

test('a password from before stricter rules is still confirmed', function () {
    $user = $this->createUser(['password' => Hash::make('secret')]);
    $this->actingAs($user);
    // Static, and left by Laravel between tests: restored as it was.
    $previous = Password::$defaultCallback;
    Password::defaults(fn () => Password::min(12)->symbols());

    try {
        $data = Validator::validate(['password' => 'secret'], ConfirmPassword::rules());
        app(ConfirmPassword::class)($data);
    } finally {
        Password::$defaultCallback = $previous;
    }

    expect(Guardian::passwordWasRecentlyConfirmed())->toBeTrue();
});

test('rules ask for the password only', function () {
    expect(ConfirmPassword::rules())->toBe(['password' => ['required', 'string']]);
});

test('only a correct password answers before the timebox ends', function () {
    $this->app->instance(Timebox::class, $timebox = new RecordingTimebox);
    $this->actingAs($this->createUser(['password' => Hash::make('secret')]));

    try {
        app(ConfirmPassword::class)(['password' => 'wrong']);
    } catch (PasswordConfirmationException) {
    }

    app(ConfirmPassword::class)(['password' => 'secret']);

    expect($timebox->earlyReturns)->toBe([false, true]);
});

test('a guard without a provider checks the password with the identifier of the user', function () {
    $user = $this->createUser(['email' => 'jane@example.com', 'password' => Hash::make('secret')]);
    $guard = new ProviderlessGuard($user);
    Auth::extend('providerless', fn (): ProviderlessGuard => $guard);
    config(['auth.guards.providerless' => ['driver' => 'providerless']]);
    Guardian::setCurrentFortress(Fortress::make()->basic('providerless')->guard('providerless'));

    try {
        app(ConfirmPassword::class)(['password' => 'wrong']);
        $this->fail('A wrong password confirmed it.');
    } catch (PasswordConfirmationException) {
    }

    app(ConfirmPassword::class)(['password' => 'secret']);

    expect(Guardian::passwordWasRecentlyConfirmed())->toBeTrue();
    expect($guard->validated[1])->toBe(['password' => 'secret', 'email' => 'jane@example.com']);
});
