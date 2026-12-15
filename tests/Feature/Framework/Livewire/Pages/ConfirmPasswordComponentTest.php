<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire\Pages;

use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Datalogix\Guardian\Framework\Livewire\Pages\ConfirmPassword;
use Datalogix\Guardian\Guardian;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

pest()->group('livewire');

test('submit confirms a correct password', function () {
    $user = $this->createUser(['password' => Hash::make('secret123')]);
    $this->actingAs($user);

    Livewire::test(ConfirmPassword::class)
        ->set('password', 'secret123')
        ->call('submit');

    expect(Guardian::passwordWasRecentlyConfirmed())->toBeTrue();
});

test('a confirmed password goes on to the intended page', function () {
    $this->loginNewUser();
    session()->put('url.intended', url('/settings'));

    Livewire::test(ConfirmPassword::class)
        ->set('password', 'password')
        ->call('submit')
        ->assertRedirect(url('/settings'));
});

test('a wrong password is told under the password', function () {
    $user = $this->createUser(['password' => Hash::make('secret123')]);
    $this->actingAs($user);

    $component = Livewire::test(ConfirmPassword::class)
        ->set('password', 'wrong')
        ->call('submit');

    expect($component->errors()->get('password'))->toBe(PasswordConfirmationException::invalid()->errors()['password']);
});
