<?php

namespace Datalogix\Guardian\Tests\Feature\Security;

use Datalogix\Guardian\Actions\ResetPassword;
use Datalogix\Guardian\Exceptions\PasswordResetException;
use Datalogix\Guardian\Guardian;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

function assertResetRefused(callable $callback): void
{
    try {
        $callback();
    } catch (PasswordResetException $exception) {
        expect($exception->getMessage())->toBe(PasswordResetException::forStatus(Password::INVALID_TOKEN)->getMessage());

        return;
    }

    test()->fail('The reset was not refused.');
}

function resetTo(string $identifier, string $token, string $password): void
{
    app(ResetPassword::class)([
        'token' => $token,
        'identifier' => $identifier,
        'password' => $password,
        'password_confirmation' => $password,
    ]);
}

test('a token cannot be used twice', function () {
    $user = $this->createUser();
    $token = Password::broker()->createToken($user);
    resetTo($user->email, $token, 'first-new-password');

    assertResetRefused(fn () => resetTo($user->email, $token, 'second-new-password'));

    expect(Hash::check('first-new-password', $user->fresh()->password))->toBeTrue();
});

test('an expired token is refused', function () {
    $user = $this->createUser(['password' => Hash::make('old-password')]);
    $token = Password::broker()->createToken($user);

    $this->travel(config('auth.passwords.users.expire') + 1)->minutes();

    assertResetRefused(fn () => resetTo($user->email, $token, 'new-password-123'));
    expect(Hash::check('old-password', $user->fresh()->password))->toBeTrue();
});

test('the token of one user does not reset the password of another', function () {
    $owner = $this->createUser(['password' => Hash::make('owner-password')]);
    $victim = $this->createUser(['password' => Hash::make('victim-password')]);
    $token = Password::broker()->createToken($owner);

    assertResetRefused(fn () => resetTo($victim->email, $token, 'new-password-123'));

    expect(Hash::check('victim-password', $victim->fresh()->password))->toBeTrue();
    expect(Hash::check('owner-password', $owner->fresh()->password))->toBeTrue();
});

test('a refused password leaves the token usable', function () {
    Guardian::getDefaultFortress()->savingPassword('history', function ($user, string $password): void {
        if ($password === 'refused-password') {
            throw ValidationException::withMessages(['password' => 'Refused.']);
        }
    });
    $user = $this->createUser(['password' => Hash::make('old-password')]);
    $token = Password::broker()->createToken($user);

    expect($this->validationErrorsOf(fn () => resetTo($user->email, $token, 'refused-password')))->toHaveKey('password');
    expect(Hash::check('old-password', $user->fresh()->password))->toBeTrue();

    resetTo($user->email, $token, 'accepted-password');

    expect(Hash::check('accepted-password', $user->fresh()->password))->toBeTrue();
});

test('the attempts on one identifier are limited whatever its case', function () {
    $user = $this->createUser(['password' => Hash::make('old-password')]);
    $token = Password::broker()->createToken($user);

    for ($i = 0; $i < Guardian::getResetPasswordFeature()->getMaxAttempts(); $i++) {
        assertResetRefused(fn () => resetTo($i % 2 ? Str::upper($user->email) : $user->email, 'wrong-token', 'new-password-123'));
    }

    try {
        resetTo($user->email, $token, 'new-password-123');
        $this->fail('The attempt over the limit was let through.');
    } catch (PasswordResetException $exception) {
        expect($exception->getMessage())->toMatch($this->rateLimitedPattern(PasswordResetException::class));
    }

    expect(Hash::check('old-password', $user->fresh()->password))->toBeTrue();
});

test('another identifier from the same address goes on', function () {
    $user = $this->createUser();
    $other = $this->createUser();

    for ($i = 0; $i < Guardian::getResetPasswordFeature()->getMaxAttempts(); $i++) {
        assertResetRefused(fn () => resetTo($user->email, 'wrong-token', 'new-password-123'));
    }

    resetTo($other->email, Password::broker()->createToken($other), 'new-password-123');

    expect(Hash::check('new-password-123', $other->fresh()->password))->toBeTrue();
});
