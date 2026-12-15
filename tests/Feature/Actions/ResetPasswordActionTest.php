<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\ResetPassword;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Events\PasswordChanged;
use Datalogix\Guardian\Events\RevokingAccess;
use Datalogix\Guardian\Exceptions\PasswordResetException;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Security\NewPasswordRules;
use Datalogix\Guardian\Testing\Fixtures\RecordingTimebox;
use Datalogix\Guardian\Tests\Concerns\ResetsPasswordThroughTheAction;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Timebox;
use Mockery;

uses(ResetsPasswordThroughTheAction::class);

it('resets the password with a valid token', function () {
    Event::fake([PasswordReset::class, PasswordChanged::class]);

    $user = $this->createUser(['password' => Hash::make('old-password')]);
    $token = Password::broker()->createToken($user);

    $status = $this->resetTo($user->email, $token, 'NewPassword123!');

    expect($status)->toBe(Password::PASSWORD_RESET);
    expect(Hash::check('NewPassword123!', $user->fresh()->password))->toBeTrue();
    Event::assertDispatched(PasswordReset::class);
    // Like a change: listeners of Guardian's event hear of every new password.
    Event::assertDispatched(PasswordChanged::class, fn (PasswordChanged $event): bool => $event->user->is($user) && $event->fortress === Guardian::getDefaultFortress());
});

test('a reset ends the access of the other browsers', function () {
    Event::fake([RevokingAccess::class]);
    $user = $this->createUser(['password' => Hash::make('old-password'), 'remember_token' => 'old-token']);

    $this->resetTo($user->email, Password::broker()->createToken($user), 'NewPassword123!');

    expect($user->fresh()->remember_token)->not->toBe('old-token');
    Event::assertDispatched(RevokingAccess::class, fn (RevokingAccess $event): bool => $event->user->is($user) && ! $event->everywhere);
});

test('a plugin sees the previous password in the transaction saving the reset one', function () {
    $user = $this->createUser(['password' => Hash::make('old-password')]);
    $outside = DB::transactionLevel();
    $seen = null;
    Guardian::getDefaultFortress()->savingPassword('seen', function (Model $user) use (&$seen): array {
        $seen = [DB::transactionLevel(), Hash::check('old-password', $user->password)];

        return [];
    });

    $this->resetTo($user->email, Password::broker()->createToken($user), 'NewPassword123!');

    expect($seen)->toBe([$outside + 1, true]);
});

test('the hooks are told the password is a reset', function () {
    $reasons = [];
    Guardian::getDefaultFortress()->savingPassword('reasons', function ($user, $password, string $reason) use (&$reasons): void {
        $reasons[] = $reason;
    });
    $user = $this->createUser(['password' => Hash::make('old-password')]);

    $this->resetTo($user->email, Password::broker()->createToken($user), 'NewPassword123!');

    expect($reasons)->toBe(['reset']);
});

it('rejects an invalid token', function () {
    $user = $this->createUser();

    expect(fn () => $this->resetTo($user->email, 'invalid-token', 'NewPassword123!'))->toThrow(PasswordResetException::class, PasswordResetException::forStatus(Password::INVALID_TOKEN)->getMessage());
});

it('rejects users who cannot access the fortress', function () {
    $user = $this->createUser(['can_access' => false, 'password' => Hash::make('old-password')]);
    $token = Password::broker()->createToken($user);

    try {
        $this->resetTo($user->email, $token, 'NewPassword123!');
        $this->fail('A user kept out of the fortress reset the password.');
    } catch (PasswordResetException $exception) {
        expect($exception->getMessage())->toBe(PasswordResetException::forStatus(Password::INVALID_TOKEN)->getMessage());
    }

    expect(Hash::check('old-password', $user->fresh()->password))->toBeTrue();
});

test('the link of a user kept out still works once let in', function () {
    $user = $this->createUser(['can_access' => false]);
    $token = Password::broker()->createToken($user);

    try {
        $this->resetTo($user->email, $token, 'NewPassword123!');
        $this->fail('A user kept out of the fortress reset the password.');
    } catch (PasswordResetException) {
    }

    $user->forceFill(['can_access' => true])->save();
    $this->resetTo($user->email, $token, 'NewPassword123!');

    expect(Hash::check('NewPassword123!', $user->fresh()->password))->toBeTrue();
});

test('an unknown identifier gets the answer of a wrong token', function () {
    expect(fn () => $this->resetTo('nobody@example.com', 'invalid-token', 'NewPassword123!'))
        ->toThrow(PasswordResetException::class, PasswordResetException::forStatus(Password::INVALID_TOKEN)->getMessage());
});

test('an unknown identifier checks a token like a known one', function () {
    $hash = Mockery::mock(app('hash'));
    $hash->shouldReceive('make')->once()->passthru();
    $hash->shouldNotReceive('check');
    Hash::swap($hash);

    expect(fn () => app(ResetPassword::class)(['token' => 'token', 'identifier' => 'nobody@example.com', 'password' => 'new-password', 'password_confirmation' => 'new-password']))
        ->toThrow(PasswordResetException::class);
});

test('an unknown identifier never reaches the broker', function () {
    $broker = Mockery::mock(Password::broker())->makePartial();
    $broker->shouldNotReceive('reset');
    Password::shouldReceive('broker')->andReturn($broker);

    expect(fn () => app(ResetPassword::class)(['token' => 'token', 'identifier' => 'nobody@example.com', 'password' => 'new-password', 'password_confirmation' => 'new-password']))
        ->toThrow(PasswordResetException::class);
});

test('a failed reset takes the time of the timebox and a done one returns early', function () {
    config(['auth.timebox_duration' => 123456]);
    $timebox = new RecordingTimebox;
    $this->app->instance(Timebox::class, $timebox);
    $user = $this->createUser();
    $token = Password::broker()->createToken($user);

    try {
        app(ResetPassword::class)(['token' => 'wrong', 'identifier' => $user->email, 'password' => 'new-password', 'password_confirmation' => 'new-password']);
    } catch (PasswordResetException) {
    }

    app(ResetPassword::class)(['token' => $token, 'identifier' => $user->email, 'password' => 'new-password', 'password_confirmation' => 'new-password']);

    expect($timebox->microseconds)->toBe([123456, 123456]);
    expect($timebox->earlyReturns)->toBe([false, true]);
});

it('limits the attempts of an ip across different identifiers', function () {
    $limit = Guardian::getResetPasswordFeature()->getMaxAttempts() * ResetPassword::IP_ATTEMPTS_MULTIPLIER;

    for ($i = 0; $i < $limit; $i++) {
        try {
            $this->resetTo("someone{$i}@example.com", 'invalid-token', 'NewPassword123!');
        } catch (PasswordResetException) {
        }
    }

    $this->expectRateLimited(PasswordResetException::class);

    $this->resetTo('one-more@example.com', 'invalid-token', 'NewPassword123!');
});

test('rules check the token the identifier and a new password', function () {
    expect(ResetPassword::rules())->toEqual([
        'token' => ['required', 'string'],
        'identifier' => Identifier::Email->rules(),
        ...NewPasswordRules::forForm(),
    ]);
});

it('accepts the current password again', function () {
    $user = $this->createUser(['password' => Hash::make('first-password-123')]);

    $this->resetTo($user->email, Password::broker()->createToken($user), 'first-password-123');

    expect(Hash::check('first-password-123', $user->fresh()->password))->toBeTrue();
});

test('resetting the password records its security event once', function () {
    Event::fake([AccountEventRecorded::class]);
    $user = $this->createUser();

    $this->resetTo($user->email, Password::broker()->createToken($user), 'NewPassword123!');

    expect(Event::dispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->type->isSecurityEvent()))->toHaveCount(1);
    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event): bool => $event->user->is($user)
        && $event->type === AccountEvent::PasswordReset);
});
