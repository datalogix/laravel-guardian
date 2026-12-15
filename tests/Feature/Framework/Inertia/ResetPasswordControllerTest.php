<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Exceptions\PasswordResetException;
use Datalogix\Guardian\Guardian;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;

it('prefills the token and the identifier', function () {
    $user = $this->createUser();
    $token = Password::broker()->createToken($user);

    $url = URL::signedRoute('auth.password.reset', ['token' => $token, 'identifier' => $user->email]);

    $this->assertInertiaPage($this->inertiaGet($url), 'Guardian/ResetPassword', [
        'token' => $token,
        'identifier' => $user->email,
        'endpoints.submit' => url('/reset-password'),
    ]);
});

test('the token may come in the query', function () {
    $url = url('/reset-password').'?'.Arr::query(['identifier' => 'someone@example.com', 'token' => 'a-token']);
    $url .= '&signature='.hash_hmac('sha256', $url, config('app.key'));

    $this->assertInertiaPage($this->inertiaGet($url), 'Guardian/ResetPassword', [
        'token' => 'a-token',
        'identifier' => 'someone@example.com',
    ]);
});

test('the page requires a signed url', function () {
    $this->inertiaGet('/reset-password/some-token')->assertForbidden();
});

it('changes the password with a valid token', function () {
    $user = $this->createUser(['password' => Hash::make('old-password')]);
    $token = Password::broker()->createToken($user);

    $this->inertiaPost('/reset-password', [
        'token' => $token,
        'identifier' => $user->email,
        'password' => 'NewPassword123!',
        'password_confirmation' => 'NewPassword123!',
    ])->assertRedirect(Guardian::getLoginUrl());

    expect(Hash::check('NewPassword123!', $user->fresh()->password))->toBeTrue();
});

it('fails for an invalid token', function () {
    $user = $this->createUser();

    $this->inertiaPost('/reset-password', [
        'token' => 'invalid',
        'identifier' => $user->email,
        'password' => 'NewPassword123!',
        'password_confirmation' => 'NewPassword123!',
    ])->assertSessionHasErrors(['identifier' => PasswordResetException::forStatus(Password::INVALID_TOKEN)->errors()['identifier'][0]]);
});

test('too many attempts are told under the identifier', function () {
    $user = $this->createUser();
    $payload = ['token' => 'invalid', 'identifier' => $user->email, 'password' => 'NewPassword123!', 'password_confirmation' => 'NewPassword123!'];

    for ($i = 0; $i < Guardian::getResetPasswordFeature()->getMaxAttempts(); $i++) {
        $this->inertiaPost('/reset-password', $payload);
    }

    $this->inertiaPost('/reset-password', $payload)
        ->assertRedirect()
        ->assertSessionHasErrors('identifier');

    expect(session('errors')->first('identifier'))->toMatch($this->rateLimitedPattern(PasswordResetException::class));
});

test('the status of the reset shows on the next login page only', function () {
    $user = $this->createUser();
    $token = Password::broker()->createToken($user);

    $this->inertiaPost('/reset-password', [
        'token' => $token,
        'identifier' => $user->email,
        'password' => 'NewPassword123!',
        'password_confirmation' => 'NewPassword123!',
    ]);

    $this->assertInertiaPage($this->inertiaGet('/login'), 'Guardian/Login', [
        'status' => __(Password::PASSWORD_RESET),
        'statusType' => 'success',
    ]);
    $this->assertInertiaPage($this->inertiaGet('/login'), 'Guardian/Login', ['status' => null]);
});

it('keeps the password when the payload is invalid', function (array $overrides, string $field) {
    $user = $this->createUser(['password' => Hash::make('old-password')]);
    $token = Password::broker()->createToken($user);

    $this->inertiaPost('/reset-password', [
        'token' => $token,
        'identifier' => $user->email,
        'password' => 'NewPassword123!',
        'password_confirmation' => 'NewPassword123!',
        ...$overrides,
    ])->assertSessionHasErrors($field);

    expect(Hash::check('old-password', $user->fresh()->password))->toBeTrue();
})->with([
    'without a token' => [['token' => ''], 'token'],
    'with a confirmation that differs' => [['password_confirmation' => 'different'], 'password'],
]);
