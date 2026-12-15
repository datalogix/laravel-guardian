<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Datalogix\Guardian\Guardian;

it('requires authentication', function () {
    $this->inertiaGet('/confirm-password')->assertRedirect(url('/login'));
});

it('renders', function () {
    $this->actingAs($this->createUser());

    $this->assertInertiaPage($this->inertiaGet('/confirm-password'), 'Guardian/ConfirmPassword', [
        'endpoints.submit' => url('/confirm-password'),
    ]);
});

test('a confirmed password goes on to the intended page', function () {
    $this->actingAs($this->createUser());

    $this->withSession(['url.intended' => url('/settings')])
        ->inertiaPost('/confirm-password', ['password' => 'password'])
        ->assertRedirect(url('/settings'));

    expect(session('auth.password_confirmed_at'))->not->toBeNull();
});

it('rejects a wrong password', function () {
    $this->actingAs($this->createUser());

    $this->inertiaPost('/confirm-password', ['password' => 'wrong-password'])
        ->assertSessionHasErrors(['password' => PasswordConfirmationException::invalid()->errors()['password'][0]]);

    expect(session('auth.password_confirmed_at'))->toBeNull();
});

test('too many attempts are told under the password', function () {
    $this->actingAs($this->createUser());

    for ($i = 0; $i < Guardian::getConfirmPasswordFeature()->getMaxAttempts(); $i++) {
        $this->inertiaPost('/confirm-password', ['password' => 'wrong-password']);
    }

    $this->inertiaPost('/confirm-password', ['password' => 'password'])
        ->assertRedirect()
        ->assertSessionHasErrors('password');

    expect(session('errors')->first('password'))->toMatch($this->rateLimitedPattern(PasswordConfirmationException::class));
    expect(session('auth.password_confirmed_at'))->toBeNull();
});
