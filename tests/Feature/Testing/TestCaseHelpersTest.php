<?php

namespace Datalogix\Guardian\Tests\Feature\Testing;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Exceptions\LoginException;
use Datalogix\Guardian\Exceptions\RegistrationException;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Concerns\MakesInertiaRequests;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use LogicException;
use PHPUnit\Framework\AssertionFailedError;

uses(MakesInertiaRequests::class);

test('migrationsIn lists the migration files of a directory in order', function () {
    $directory = sys_get_temp_dir().'/guardian-migrations-'.uniqid();
    mkdir($directory);
    touch($directory.'/2026_01_01_000002_second.php');
    touch($directory.'/2026_01_01_000001_first.php');
    touch($directory.'/README.md');

    try {
        expect($this->migrationsIn($directory))->toBe([$directory.'/2026_01_01_000001_first.php', $directory.'/2026_01_01_000002_second.php'])
            ->and($this->migrationsIn($directory.'/missing'))->toBe([]);
    } finally {
        array_map(unlink(...), glob($directory.'/*'));
        rmdir($directory);
    }
});

test('loadedMigrations lists those of the files and directories loaded', function () {
    $this->app->make('migrator')->path(dirname(__DIR__, 2).'/Fixtures/migrations');
    $this->app->make('migrator')->path(dirname(__DIR__, 3).'/src/Testing/database/migrations/0000_00_00_000000_create_users_table.php');

    expect($this->loadedMigrations())
        ->toContain('2026_01_01_100001_add_nickname_column_to_users_table')
        ->toContain('0000_00_00_000000_create_users_table');
});

test('loginNewUser acts as a verified user', function () {
    $user = $this->loginNewUser(['name' => 'Ana']);

    $this->assertAuthenticatedAs($user);
    expect($user->name)->toBe('Ana');
    expect($user->hasVerifiedEmail())->toBeTrue();
    expect(Guardian::passwordWasRecentlyConfirmed())->toBeFalse();
});

test('loginNewUser can confirm the password and keep the email unverified', function () {
    $user = $this->loginNewUser(['email_verified_at' => null], confirmPassword: true);

    expect($user->hasVerifiedEmail())->toBeFalse();
    expect(Guardian::passwordWasRecentlyConfirmed())->toBeTrue();
});

test('inertia requests carry the inertia header', function () {
    Route::delete('/inertia-probe', fn () => request()->header('X-Inertia'));

    $this->inertiaDelete('/inertia-probe')->assertOk()->assertContent('true');
});

test('validationErrorsOf gives the validation errors', function () {
    $errors = $this->validationErrorsOf(fn (): never => throw ValidationException::withMessages(['email' => 'Taken.']));

    expect($errors)->toBe(['email' => ['Taken.']]);
});

test('validationErrorsOf fails without a validation error', function () {
    expect(fn () => $this->validationErrorsOf(fn (): null => null))
        ->toThrow(AssertionFailedError::class, 'No validation error was thrown.');
});

test('an account event is found by its type, user and details', function () {
    Event::fake([AccountEventRecorded::class]);
    $user = $this->createUser();
    $other = $this->createUser();

    Guardian::recordAccountEvent($user, AccountEvent::LoginFailed, ['count' => 2]);

    $event = $this->assertAccountEventRecorded(AccountEvent::LoginFailed);
    expect($event->details)->toBe(['count' => 2]);
    $this->assertAccountEventRecorded(AccountEvent::LoginFailed, $user, ['count' => 2]);
    $this->assertAccountEventNotRecorded(AccountEvent::LoginFailed, $other);
    $this->assertAccountEventNotRecorded(AccountEvent::LoginFailed, $user, ['count' => 3]);
    $this->assertAccountEventNotRecorded(AccountEvent::LoginFailed, $user, ['count' => '2']);
    $this->assertAccountEventNotRecorded(AccountEvent::LoggedOut);
});

test('the first matching account event is returned', function () {
    Event::fake([AccountEventRecorded::class]);
    $user = $this->createUser();

    Guardian::recordAccountEvent($user, AccountEvent::LoggedOut);
    Guardian::recordAccountEvent($user, AccountEvent::LoginFailed, ['count' => 1]);
    Guardian::recordAccountEvent($user, AccountEvent::LoginFailed, ['count' => 2]);

    expect($this->assertAccountEventRecorded(AccountEvent::LoginFailed)->details)->toBe(['count' => 1]);
    expect($this->recordedAccountEvents(AccountEvent::LoginFailed, $user))->toHaveCount(2);
});

test('an account event recorded fails the not recorded assertion', function () {
    Event::fake([AccountEventRecorded::class]);
    Guardian::recordAccountEvent($this->createUser(), AccountEvent::LoggedOut);

    expect(fn () => $this->assertAccountEventNotRecorded(AccountEvent::LoggedOut))
        ->toThrow(AssertionFailedError::class, 'The [logged_out] account event was recorded.');
});

test('an account event not recorded fails the assertion', function () {
    Event::fake([AccountEventRecorded::class]);

    expect(fn () => $this->assertAccountEventRecorded(AccountEvent::LoginFailed))
        ->toThrow(AssertionFailedError::class, 'The [login_failed] account event was not recorded.');
});

test('without a type no account event at all is recorded', function () {
    Event::fake([AccountEventRecorded::class]);
    $this->assertAccountEventNotRecorded();

    Guardian::recordAccountEvent($this->createUser(), AccountEvent::LoggedOut);

    expect(fn () => $this->assertAccountEventNotRecorded())
        ->toThrow(AssertionFailedError::class, 'An account event was recorded.');
});

test('the account event assertions need the events faked', function () {
    expect(fn () => $this->assertAccountEventNotRecorded())
        ->toThrow(AssertionFailedError::class, 'Call Event::fake([AccountEventRecorded::class]) first.');
});

test('the rate limited pattern matches whatever the seconds left', function (int $seconds) {
    expect(RegistrationException::rateLimited($seconds)->getMessage())->toMatch($this->rateLimitedPattern(RegistrationException::class));
})->with(['one second' => [1], 'a minute' => [60], 'an hour' => [3600]]);

test('the rate limited pattern matches no other message', function () {
    expect(LoginException::invalid()->getMessage())->not->toMatch($this->rateLimitedPattern(LoginException::class));
});

test('withFortresses throws once the application booted', function () {
    expect(fn () => $this->withFortresses(fn (): array => []))
        ->toThrow(LogicException::class, 'The fortresses are registered once the application boots: choose them in defineEnvironment().');
});

test('assertInertiaPage checks the component and the props by their path', function () {
    Route::get('/inertia-page', fn () => Inertia::render('Guardian/PlanChoice', ['plans' => [['name' => 'Pro']]]));

    $this->assertInertiaPage($this->inertiaGet('/inertia-page'), 'Guardian/PlanChoice', ['plans.0.name' => 'Pro']);

    expect(fn () => $this->assertInertiaPage($this->inertiaGet('/inertia-page'), 'Guardian/PlanChoice', ['plans.0.name' => 'Basic']))
        ->toThrow(AssertionFailedError::class);
})->group('inertia');

test('assertInertiaPage fails without the inertia header', function () {
    Route::get('/inertia-like', fn () => response()->json(['component' => 'Guardian/PlanChoice', 'props' => []]));

    expect(fn () => $this->assertInertiaPage($this->inertiaGet('/inertia-like'), 'Guardian/PlanChoice'))
        ->toThrow(AssertionFailedError::class);
});
