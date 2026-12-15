<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire\Pages;

use Datalogix\Guardian\Framework\Livewire\Pages\ResetPassword;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Concerns\SkipsWithTallkit;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;

pest()->group('livewire');

uses(SkipsWithTallkit::class);

test('the link of the email fills in the token and the identifier', function () {
    Livewire::withQueryParams(['token' => 'a-token', 'identifier' => 'jane@example.com'])
        ->test(ResetPassword::class)
        ->assertSet('token', 'a-token')
        ->assertSet('identifier', 'jane@example.com');
});

test('submit resets the password with a valid token', function () {
    $this->skipWithTallkit();

    $user = $this->createUser(['password' => Hash::make('old-password')]);
    $token = Password::broker()->createToken($user);

    Livewire::test(ResetPassword::class, ['token' => $token, 'identifier' => $user->email])
        ->set('password', 'NewPassword123!')
        ->set('password_confirmation', 'NewPassword123!')
        ->call('submit')
        ->assertRedirect(Guardian::getLoginUrl());

    expect(Hash::check('NewPassword123!', $user->fresh()->password))->toBeTrue();
    expect(session('status'))->toBe(__(Password::PASSWORD_RESET));
    expect(session('status_type'))->toBe('success');
});

test('submit fails for an invalid token', function () {
    $user = $this->createUser();

    Livewire::test(ResetPassword::class, ['token' => 'invalid', 'identifier' => $user->email])
        ->set('password', 'NewPassword123!')
        ->set('password_confirmation', 'NewPassword123!')
        ->call('submit')
        ->assertHasErrors('identifier');
});

test('a link without its token tells so on the form', function () {
    $user = $this->createUser(['password' => Hash::make('old-password')]);

    Livewire::test(ResetPassword::class, ['token' => '', 'identifier' => $user->email])
        ->set('password', 'NewPassword123!')
        ->set('password_confirmation', 'NewPassword123!')
        ->call('submit')
        ->assertHasErrors('token')
        ->assertSet('password', '');

    expect(Hash::check('old-password', $user->fresh()->password))->toBeTrue();
});

test('a password not confirmed is told under the password', function () {
    $user = $this->createUser();

    Livewire::test(ResetPassword::class, ['token' => 'token', 'identifier' => $user->email])
        ->set('password', 'NewPassword123!')
        ->set('password_confirmation', 'Another123!')
        ->call('submit')
        ->assertHasErrors('password');
});
