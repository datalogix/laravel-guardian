<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Actions\ResetPassword;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;

function loggedInWithTheOldPassword(): User
{
    $user = test()->createUser(['password' => Hash::make('old-password')]);

    app(Login::class)(['identifier' => $user->email, 'password' => 'old-password']);

    return $user;
}

function resetThePasswordOf(User $user): void
{
    app(ResetPassword::class)([
        'token' => Password::broker()->createToken($user),
        'identifier' => $user->email,
        'password' => 'NewPassword123!',
        'password_confirmation' => 'NewPassword123!',
    ]);
}

/**
 * A later request of the same browser, which reads the user from the session again.
 */
function visitAProtectedPage(): TestResponse
{
    Auth::forgetGuards();

    return test()->get(Guardian::getConfirmPasswordFeature()->getUrl());
}

test('the session stays logged in while the password does not change', function () {
    loggedInWithTheOldPassword();

    visitAProtectedPage()->assertOk();
    visitAProtectedPage()->assertOk();
});

test('resetting the password logs out a session opened with the old one', function () {
    $user = loggedInWithTheOldPassword();
    visitAProtectedPage()->assertOk();

    resetThePasswordOf($user);

    visitAProtectedPage()->assertRedirect(Guardian::getLoginFeature()->getUrl());
    $this->assertGuest();
});

test('a password reset right after logging in still logs the session out', function () {
    // No request of the session between logging in and the reset.
    $user = loggedInWithTheOldPassword();

    resetThePasswordOf($user);

    visitAProtectedPage()->assertRedirect(Guardian::getLoginFeature()->getUrl());
});
