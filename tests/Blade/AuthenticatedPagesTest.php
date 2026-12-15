<?php

namespace Datalogix\Guardian\Tests\Blade;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Livewire\Pages\EmailVerificationPrompt;
use Datalogix\Guardian\Guardian;
use Illuminate\Support\Str;
use Livewire\Livewire;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->product()->default()->emailVerification(isRequired: false),
    ]);
});

test('the email verification prompt', function () {
    $this->actingAs($this->createUser(['email_verified_at' => null]));

    $this->assertRendersInBothLanguages(fn () => $this->get('/email-verification/prompt'), [
        'Verify your email',
        "Click the link we emailed you to verify your address. Didn't get it? We can send you another.",
        'Resend verification email',
        'Log out',
    ]);
});

test('the confirm password page', function () {
    $this->actingAs($this->createUser());

    $this->assertRendersInBothLanguages(fn () => $this->get(Guardian::getConfirmPasswordFeature()->getUrl()), [
        'Confirm your password',
        'This is a secure area. Please confirm your password before continuing.',
        'Password',
    ]);
});

test('confirm password binds its field and submits', function () {
    $this->actingAs($this->createUser());

    $this->get(Guardian::getConfirmPasswordFeature()->getUrl())->assertOk()->assertSeeInOrder([
        'wire:submit="submit"',
        'name="password"',
        'wire:model="password"',
        'type="submit"',
        __('Confirm'),
    ], false);
});

test('an action staying on the page shows its status once', function () {
    $this->actingAs($this->createUser(['email_verified_at' => null]));

    Livewire::test(EmailVerificationPrompt::class)->call('submit')->assertSee(__('Verification link sent!'));

    expect(session('_flash.new', []))->not->toContain('status');
});

test('the email verification prompt logs out with a post', function () {
    $this->actingAs($this->createUser(['email_verified_at' => null]));

    $this->get('/email-verification/prompt')->assertOk()->assertSeeInOrder([
        'method="POST"',
        'action="'.Guardian::getLogoutUrl().'"',
        'name="_token"',
        'type="submit"',
        'Log out',
    ], false);
});

test('the email verification prompt logs out with a form of its own under the card', function () {
    $this->actingAs($this->createUser(['email_verified_at' => null]));

    $html = $this->get('/email-verification/prompt')->assertOk()->getContent();
    $logoutForm = strpos($html, '<form method="POST" action="'.Guardian::getLogoutUrl().'"');

    expect($logoutForm)->not->toBeFalse();
    expect($logoutForm)->toBeGreaterThan(strpos($html, '</form>'));
});

test('confirm password focuses a password field the browser can fill', function () {
    $this->actingAs($this->createUser());

    $input = Str::match('/<input[^>]*name="password"[^>]*>/', $this->get(Guardian::getConfirmPasswordFeature()->getUrl())->assertOk()->getContent());

    expect($input)->toContain('type="password"')->toContain('autocomplete="current-password"')->toContain('autofocus');
});

test('each page has its title before the name of the application', function () {
    config(['app.name' => 'Acme']);
    $this->actingAs($this->createUser(['email_verified_at' => null]));

    $this->get('/email-verification/prompt')->assertOk()->assertSee('<title>Verify your email - Acme</title>', false);
    $this->get(Guardian::getConfirmPasswordFeature()->getUrl())->assertOk()->assertSee('<title>Confirm your password - Acme</title>', false);
});
