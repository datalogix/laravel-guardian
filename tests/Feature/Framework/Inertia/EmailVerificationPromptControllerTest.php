<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Fixtures\Users\NonEloquentUnverifiedUser;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

it('renders for unverified users', function () {
    $this->actingAs($this->createUser(['email_verified_at' => null]));

    $this->assertInertiaPage($this->inertiaGet('/email-verification/prompt'), 'Guardian/EmailVerificationPrompt', [
        'logoutUrl' => url('/logout'),
        'endpoints.submit' => url('/email-verification/prompt'),
    ]);
});

test('a verified user goes on to the intended page', function () {
    $this->actingAs($this->createUser(['email_verified_at' => now()]));

    $this->withSession(['url.intended' => url('/settings')])
        ->inertiaGet('/email-verification/prompt')
        ->assertRedirect(url('/settings'));
});

test('asking again once verified elsewhere goes on to the intended page', function () {
    Notification::fake();
    $user = $this->createUser(['email_verified_at' => null]);
    $this->actingAs($user);
    $user->markEmailAsVerified();

    $this->withSession(['url.intended' => url('/settings')])
        ->inertiaPost('/email-verification/prompt')
        ->assertRedirect(url('/settings'));

    Notification::assertNothingSent();
});

test('submit resends the notification and stays on the page', function () {
    Notification::fake();
    $user = $this->createUser(['email_verified_at' => null]);
    $this->actingAs($user);

    $this->from('/email-verification/prompt')
        ->inertiaPost('/email-verification/prompt')
        ->assertRedirect('/email-verification/prompt')
        ->assertSessionHas('status', __('Verification link sent!'))
        ->assertSessionHas('status_type', 'success');

    Notification::assertSentTo($user, VerifyEmail::class);
});

test('asking again too soon tells how long to wait', function () {
    Notification::fake();
    $this->actingAs($this->createUser(['email_verified_at' => null]));
    $limit = Guardian::getEmailVerificationPromptFeature()->getMaxAttempts();

    for ($i = 0; $i < $limit; $i++) {
        $this->from('/email-verification/prompt')->inertiaPost('/email-verification/prompt');
    }

    $this->from('/email-verification/prompt')->inertiaPost('/email-verification/prompt')
        ->assertSessionHas('status', fn (string $status): bool => str_starts_with($status, 'Too many attempts. Please try again in '))
        ->assertSessionHas('status_type', 'danger');

    $this->assertInertiaPage($this->inertiaGet('/email-verification/prompt'), 'Guardian/EmailVerificationPrompt', ['statusType' => 'danger']);
});

test('a user of a provider that is not eloquent is told the link was not sent', function () {
    $this->actingAs(new NonEloquentUnverifiedUser);

    $this->from('/email-verification/prompt')
        ->inertiaPost('/email-verification/prompt')
        ->assertRedirect('/email-verification/prompt')
        ->assertSessionHas('status', __('Failed to send verification link. Please try again later.'))
        ->assertSessionHas('status_type', 'danger');
});
