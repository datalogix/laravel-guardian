<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Guardian;
use Illuminate\Support\Facades\URL;

dataset('pages with an identifier', [
    'login' => ['auth.login'],
    'register' => ['auth.register'],
    'forgot password' => ['auth.password.forgot'],
    'reset password' => ['auth.password.reset'],
]);

test('the page gets the label of the identifier', function (string $route) {
    // Signed and with a token, as the reset password page needs; the other pages ignore both.
    $this->inertiaGet(URL::signedRoute($route, ['token' => 'a-token']))
        ->assertJsonPath('props.identifierField.label', Guardian::getIdentifierType()->label());
})->with('pages with an identifier');

test('the errors name the identifier by its label', function (string $route) {
    $this->inertiaPost(route("{$route}.submit"), ['identifier' => 'nope'])
        ->assertSessionHasErrors(['identifier' => __('validation.email', ['attribute' => Guardian::getIdentifierType()->label()])]);
})->with('pages with an identifier');
