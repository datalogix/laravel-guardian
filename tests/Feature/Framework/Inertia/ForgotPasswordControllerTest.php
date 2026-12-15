<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Actions\ForgotPassword;
use Datalogix\Guardian\Exceptions\PasswordResetException;
use Datalogix\Guardian\Guardian;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

it('renders the page', function () {
    $this->assertInertiaPage($this->inertiaGet('/forgot-password'), 'Guardian/ForgotPassword', [
        'identifierField.key' => 'email',
        'identifierField.type' => 'email',
        'description' => "Enter your email address and we'll send you a password reset link.",
        'loginUrl' => url('/login'),
    ]);
});

it('sends the link and flashes the status', function () {
    Notification::fake();
    $user = $this->createUser(['email' => 'forgot@example.com']);

    $this->inertiaPost('/forgot-password', ['identifier' => 'forgot@example.com'])
        ->assertRedirect(url('/forgot-password'))
        ->assertSessionHas('status', __(ForgotPassword::GENERIC_STATUS))
        ->assertSessionHas('status_type', 'success');

    Notification::assertSentTo($user, ResetPassword::class);
});

it('gives the same answer for an unknown identifier', function () {
    Notification::fake();
    $this->createUser(['email' => 'known@example.com']);

    $this->inertiaPost('/forgot-password', ['identifier' => 'known@example.com'])->assertRedirect(url('/forgot-password'));
    $known = session('status');

    session()->forget('status');

    $this->inertiaPost('/forgot-password', ['identifier' => 'nobody@example.com'])->assertRedirect(url('/forgot-password'));

    expect($known)->toBe(__(ForgotPassword::GENERIC_STATUS));
    expect(session('status'))->toBe($known);
});

test('too many attempts are told under the identifier', function () {
    Notification::fake();

    for ($i = 0; $i < Guardian::getForgotPasswordFeature()->getMaxAttempts(); $i++) {
        $this->inertiaPost('/forgot-password', ['identifier' => 'forgot@example.com']);
    }

    $this->inertiaPost('/forgot-password', ['identifier' => 'forgot@example.com'])
        ->assertRedirect()
        ->assertSessionHasErrors('identifier');

    expect(session('errors')->first('identifier'))->toMatch($this->rateLimitedPattern(PasswordResetException::class));
});
