<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire\Pages;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Livewire\Pages\ForgotPassword;
use Datalogix\Guardian\Framework\Livewire\Pages\Login;
use Datalogix\Guardian\Framework\Livewire\Pages\Register;
use Datalogix\Guardian\Framework\Livewire\Pages\ResetPassword;
use Datalogix\Guardian\Guardian;
use Livewire\Livewire;

use function Orchestra\Testbench\Pest\defineEnvironment;

// What every page with the identifier field does with it.

pest()->group('livewire');

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()]);
});

test('the errors name the identifier by its label', function (string $page, array $mount) {
    $component = Livewire::test($page, $mount)->set('identifier', '')->call('submit');

    expect($component->errors()->first('identifier'))
        ->toBe(__('validation.required', ['attribute' => Guardian::getIdentifierType()->label()]));
})->with([
    'login' => [Login::class, []],
    'register' => [Register::class, []],
    'forgot password' => [ForgotPassword::class, []],
    'reset password' => [ResetPassword::class, ['token' => 'token', 'identifier' => '']],
]);

test('a failed login keeps the identifier typed', function () {
    Livewire::test(Login::class)
        ->set('identifier', 'someone@example.com')
        ->set('password', 'wrong-password')
        ->call('submit')
        ->assertHasErrors('identifier')
        ->assertSet('identifier', 'someone@example.com')
        ->assertSet('password', '');
});
