<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire\Pages;

use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Framework\Livewire\Pages\ForgotPassword;
use Datalogix\Guardian\Framework\Livewire\Pages\Login;
use Datalogix\Guardian\Framework\Livewire\Pages\Register;
use Datalogix\Guardian\Framework\Livewire\Pages\ResetPassword;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

// What the browser sends back cannot change what the page was given: the reset token, or the identifier.

pest()->group('livewire');

test('a locked property cannot be changed by the browser', function (string $page, string $property, mixed $value) {
    expect(fn () => Livewire::test($page, $page === ResetPassword::class ? ['token' => 'token', 'identifier' => 'jane@example.com'] : [])
        ->set($property, $value))
        ->toThrow(CannotUpdateLockedPropertyException::class);
})->with([
    'the identifier of the login' => [Login::class, 'identifierType', Identifier::Username],
    'the identifier of the registration' => [Register::class, 'identifierType', Identifier::Username],
    'the identifier of the forgotten password' => [ForgotPassword::class, 'identifierType', Identifier::Username],
    'the identifier of the reset' => [ResetPassword::class, 'identifierType', Identifier::Username],
    'the reset token' => [ResetPassword::class, 'token', 'another-token'],
]);
