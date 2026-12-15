<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire\Pages;

use Datalogix\Guardian\Exceptions\LoginException;
use Datalogix\Guardian\Framework\Livewire\Pages\Login;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

pest()->group('livewire');

test('wrong credentials are told under the identifier', function () {
    $user = $this->createUser(['password' => Hash::make('secret123')]);

    $component = Livewire::test(Login::class)
        ->set('identifier', $user->email)
        ->set('password', 'wrong-password')
        ->call('submit');

    expect($component->errors()->get('identifier'))->toBe(LoginException::invalid()->errors()['identifier']);
});
