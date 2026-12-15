<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire\Pages;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Livewire\Pages\Register;
use Livewire\Livewire;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->identifierType('username')->default()]);
});

test('an identifier other than the email also asks the email', function () {
    Livewire::test(Register::class)
        ->set('name', 'New User')
        ->set('identifier', 'newuser')
        ->set('email', 'new@example.com')
        ->set('password', 'Password123!')
        ->set('password_confirmation', 'Password123!')
        ->call('submit')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('users', ['username' => 'newuser', 'email' => 'new@example.com']);
});
