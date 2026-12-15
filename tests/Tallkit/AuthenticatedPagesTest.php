<?php

namespace Datalogix\Guardian\Tests\Tallkit;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Livewire\Pages\EmailVerificationPrompt;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Status;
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
    ]);
});

test('the email verification prompt logs out with a form of its own under the page', function () {
    config(['app.name' => 'Acme']);
    $this->actingAs($this->createUser(['email_verified_at' => null]));

    $html = $this->get('/email-verification/prompt')->assertOk()->getContent();

    expect($html)->toContain('<title>Verify your email - Acme</title>');
    $pageForm = strpos($html, '</form>');
    $logoutForm = strpos($html, '<form method="POST" action="'.Guardian::getLogoutUrl().'"');

    expect($logoutForm)->not->toBeFalse();
    expect($logoutForm)->toBeGreaterThan($pageForm);
    expect(substr($html, $logoutForm, 300))->toContain('name="_token"');
    expect(substr($html, $logoutForm, strpos($html, '</form>', $logoutForm) - $logoutForm))->toContain(__('Log out'));
    expect($html)->not->toContain('form="guardian-logout"');
});

test('confirm password binds its field and submits', function () {
    $this->actingAs($this->createUser());

    $this->get(Guardian::getConfirmPasswordFeature()->getUrl())->assertOk()
        ->assertSeeInOrder(['wire:submit="submit"', 'name="password"', 'type="submit"', __('Confirm')], false)
        ->assertSee('wire:model="password"', false);
});

test('an action staying on the page shows its status once', function () {
    $this->actingAs($this->createUser(['email_verified_at' => null]));

    // tallkit alerts only once the session has started, as it has on a request.
    $this->withSession([]);

    Livewire::test(EmailVerificationPrompt::class)->call('submit')->assertSee(__('Verification link sent!'));

    expect(session('_flash.new', []))->not->toContain('status');
});

test('confirm password focuses a password field the browser can fill', function () {
    $this->actingAs($this->createUser());

    $input = Str::match('/<input[^>]*name="password"[^>]*>/', $this->get(Guardian::getConfirmPasswordFeature()->getUrl())->assertOk()->getContent());

    expect($input)->toContain('type="password"')->toContain('autocomplete="current-password"')->toContain('autofocus');
});

test('the confirm password page has its title before the name of the application', function () {
    config(['app.name' => 'Acme']);
    $this->actingAs($this->createUser());

    $this->get(Guardian::getConfirmPasswordFeature()->getUrl())->assertOk()->assertSee('<title>Confirm your password - Acme</title>', false);
});

test('the confirm password page shows a status above the form', function () {
    // tallkit alerts only once the session has started, as it has on a request.
    $this->withSession([]);
    $this->actingAs($this->createUser());
    Status::flash('Check your inbox.', 'warning');

    $this->get(Guardian::getConfirmPasswordFeature()->getUrl())->assertOk()
        ->assertSeeInOrder(['role="alert"', 'Check your inbox.', 'name="password"'], false);
});
