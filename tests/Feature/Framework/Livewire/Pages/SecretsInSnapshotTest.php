<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire\Pages;

use Closure;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Livewire\Pages\ConfirmPassword;
use Datalogix\Guardian\Framework\Livewire\Pages\Login;
use Datalogix\Guardian\Framework\Livewire\Pages\Register;
use Datalogix\Guardian\Framework\Livewire\Pages\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;

use function Orchestra\Testbench\Pest\defineEnvironment;

// Livewire sends public properties back to the browser: a secret must not outlive the action.

pest()->group('livewire');

const SECRET = 'MySecretPassw0rd!';

defineEnvironment(function () {
    // With a field to accept, so a registration without accepting it fails.
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()->registrationField('newsletter', ['accepted'])]);
});

test('a failed attempt does not send the secret back to the browser', function (string $page, array $fields, array $mount = [], ?Closure $arrange = null) {
    // Called on the test case, so it reaches its protected helpers.
    $arrange?->call($this);

    $component = Livewire::test($page, $mount);

    foreach ($fields as $field => $value) {
        $component->set($field, $value);
    }

    $component->call('submit')->assertHasErrors();

    expect(json_encode($component->snapshot))->not->toContain(SECRET);
})->with([
    'logging in' => [Login::class, [
        'identifier' => 'someone@example.com',
        'password' => SECRET,
    ]],
    'registering' => [Register::class, [
        'name' => 'New User',
        'identifier' => 'new@example.com',
        'password' => SECRET,
        'password_confirmation' => SECRET,
        'fields' => ['newsletter' => false],
    ]],
    'resetting the password' => [ResetPassword::class, [
        'password' => SECRET,
        'password_confirmation' => SECRET,
    ], ['token' => 'not-a-valid-token', 'identifier' => 'someone@example.com']],
    'confirming the password' => [ConfirmPassword::class, ['password' => SECRET], [], function (): void {
        $this->actingAs($this->createUser());
    }],
]);

test('a successful attempt does not send the secret back to the browser either', function (string $page, array $fields, ?Closure $mount = null, ?Closure $arrange = null) {
    $arrange?->call($this);

    $component = Livewire::test($page, $mount?->call($this) ?? []);

    foreach ($fields as $field => $value) {
        $component->set($field, $value);
    }

    $component->call('submit')->assertHasNoErrors();

    expect(json_encode($component->snapshot))->not->toContain(SECRET);
})->with([
    'logging in' => [Login::class, [
        'identifier' => 'someone@example.com',
        'password' => SECRET,
    ], null, function (): void {
        $this->createUser(['email' => 'someone@example.com', 'password' => Hash::make(SECRET)]);
    }],
    'resetting the password' => [ResetPassword::class, [
        'password' => SECRET,
        'password_confirmation' => SECRET,
    ], function (): array {
        $user = $this->createUser();

        return ['token' => Password::broker()->createToken($user), 'identifier' => $user->email];
    }],
    'confirming the password' => [ConfirmPassword::class, ['password' => SECRET], null, function (): void {
        $this->actingAs($this->createUser(['password' => Hash::make(SECRET)]));
    }],
]);
