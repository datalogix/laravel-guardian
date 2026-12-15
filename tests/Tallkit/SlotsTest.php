<?php

namespace Datalogix\Guardian\Tests\Tallkit;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Livewire\Pages\Register;
use Datalogix\Guardian\Guardian;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

defineEnvironment(function ($app) {
    $app['view']->addNamespace('guardian-tests', dirname(__DIR__).'/Fixtures/views');

    $this->withFortresses(fn (): array => [Fortress::make()->product()->emailVerification(isRequired: false)->default()]);
});

/**
 * The page, as a guest or a user with an unverified email sees it.
 */
function visitPage(string $page): TestResponse
{
    $user = test()->createUser(['email_verified_at' => null]);

    return match ($page) {
        'reset-password' => test()->get(Guardian::getResetPasswordUrl('a-token', $user)),
        'confirm-password', 'email-verification-prompt' => test()->actingAs($user)->get(Guardian::findFeatureByPage($page)->getUrl()),
        default => test()->get(Guardian::findFeatureByPage($page)->getUrl()),
    };
}

dataset('pages', [
    'login' => ['login', 'name="identifier"'],
    'register' => ['register', 'name="name"'],
    'forgot password' => ['forgot-password', 'name="identifier"'],
    'reset password' => ['reset-password', 'name="identifier"'],
    'confirm password' => ['confirm-password', 'name="password"'],
    'email verification prompt' => ['email-verification-prompt', 'Resend verification email'],
]);

test('the slots go around each page like those of the Inertia pages', function (string $page, string $field) {
    Guardian::getCurrentOrDefaultFortress()
        ->slot("{$page}.top", 'top', livewire: fn (): string => '<p>slot: top</p>')
        ->slot("{$page}.before", 'before', livewire: fn (): string => '<p>slot: before</p>')
        ->slot("{$page}.after", 'after', livewire: fn (): string => '<p>slot: after</p>');

    visitPage($page)->assertOk()->assertSeeInOrder(['slot: top', '<h1', 'slot: before', $field, 'slot: after'], false);
})->with('pages');

test('the after slot comes before the links under the page', function () {
    Guardian::getCurrentOrDefaultFortress()->slot('login.after', 'after', livewire: fn (): string => '<p>slot: after</p>');

    $this->get('/login')->assertOk()->assertSeeInOrder(['slot: after', "Don't have an account?"], false);
});

test('register shows the fields of its slot in the form', function () {
    $this->get('/register')->assertOk()->assertDontSee('name="fields[phone]"', false);

    Guardian::getCurrentOrDefaultFortress()->slot('register.fields', 'phone', livewire: fn (): string => '<input name="fields[phone]">');

    $this->get('/register')->assertOk()->assertSeeInOrder(['name="password_confirmation"', 'name="fields[phone]"', 'Create account'], false);
});

test('the top slot stays with a layout of the application', function (string $page, string $field) {
    Guardian::getCurrentOrDefaultFortress()
        ->layout('guardian-tests::layouts.app')
        ->slot("{$page}.top", 'top', livewire: fn (): string => '<p>slot: top</p>');

    visitPage($page)->assertOk()->assertSeeInOrder(['slot: top', '<h1', $field], false);
})->with('pages');

test('the top slot is placed once', function (string $page, string $field) {
    Guardian::getCurrentOrDefaultFortress()->slot("{$page}.top", 'top', livewire: fn (): string => '<p>slot: top</p>');

    $html = visitPage($page)->assertOk()->assertSee($field, false)->getContent();

    expect(substr_count($html, 'slot: top'))->toBe(1);
})->with('pages');

test('the before slot comes before the form', function (string $page, string $field) {
    Guardian::getCurrentOrDefaultFortress()->slot("{$page}.before", 'before', livewire: fn (): string => '<p>slot: before</p>');

    visitPage($page)->assertOk()->assertSeeInOrder(['<h1', 'slot: before', '<form', $field], false);
})->with('pages');

test('a view of every page is given the page', function () {
    Guardian::getCurrentOrDefaultFortress()->slot('*.top', 'page', livewire: 'guardian-tests::slots.page');

    visitPage('login')->assertOk()->assertSeeInOrder(['slot view: login', '<h1'], false);
    visitPage('register')->assertOk()->assertSeeInOrder(['slot view: register', '<h1'], false);
});

test('the slots of every page go on each page', function () {
    Guardian::getCurrentOrDefaultFortress()
        ->slot('*.top', 'top', livewire: fn (string $page): string => "<p>every top: {$page}</p>")
        ->slot('*.after', 'after', livewire: fn (string $page): string => "<p>every after: {$page}</p>");

    visitPage('login')->assertOk()->assertSeeInOrder(['every top: login', '<h1', 'name="identifier"', 'every after: login'], false);
    visitPage('forgot-password')->assertOk()->assertSeeInOrder(['every top: forgot-password', '<h1', 'name="identifier"', 'every after: forgot-password'], false);
});

test('a registration field of a view shows its error under it', function () {
    Guardian::getCurrentOrDefaultFortress()
        ->registrationField('phone', ['required', 'string'])
        ->slot('register.fields', 'phone', livewire: 'guardian-tests::slots.tallkit-phone');

    Livewire::test(Register::class)
        ->call('submit')
        ->assertHasErrors('fields.phone')
        ->assertSeeHtmlInOrder([
            'name="password_confirmation"',
            'name="fields.phone"',
            'wire:model="fields.phone"',
            'aria-invalid="true"',
            __('validation.required', ['attribute' => 'fields.phone']),
            __('Create account'),
        ]);
});
