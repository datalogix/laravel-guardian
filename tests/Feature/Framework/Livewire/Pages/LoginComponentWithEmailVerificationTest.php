<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire\Pages;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Livewire\Pages\Login;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()]);
});

test('submit sends an unverified user to the verification prompt', function () {
    $user = $this->createUser(['password' => Hash::make('secret123'), 'email_verified_at' => null]);

    Livewire::test(Login::class)
        ->set('identifier', $user->email)
        ->set('password', 'secret123')
        ->call('submit')
        ->assertRedirect(url('/email-verification/prompt'));
});
