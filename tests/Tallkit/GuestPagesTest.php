<?php

namespace Datalogix\Guardian\Tests\Tallkit;

use Datalogix\Guardian\Contracts\IdentifierType;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Livewire\Pages\Login;
use Datalogix\Guardian\Framework\Livewire\Pages\ResetPassword;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Status;
use Datalogix\Guardian\Testing\Fixtures\Enums\CpfIdentifier;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Livewire\Livewire;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->emailVerification(isRequired: false)->default()]);
});

test('the login page', function () {
    $this->assertRendersInBothLanguages(fn () => $this->get('/login'), [
        'Enter your details to access your account',
        'Password',
        'Remember me',
        'Forgot your password?',
        "Don't have an account?",
    ]);
});

test('login binds its fields and submits', function () {
    $this->get('/login')->assertOk()
        ->assertSeeInOrder([
            'wire:submit="submit"',
            'name="identifier"',
            'autocomplete="username"',
            'required="required"',
            'autofocus="autofocus"',
            'type="password"',
            'name="password"',
            'autocomplete="current-password"',
            'required="required"',
            'type="checkbox"',
            'name="remember"',
            'type="submit"',
        ], false)
        ->assertSee('wire:model="identifier"', false)
        ->assertSee('wire:model="password"', false)
        ->assertSee('wire:model="remember"', false);
});

test('the forms post so a submit before Livewire keeps the password out of the URL', function () {
    foreach (['/login', '/register', '/forgot-password'] as $page) {
        $this->get($page)->assertOk()->assertSeeInOrder(['<form', 'method="POST"', 'wire:submit="submit"'], false);
    }
});

test('login shows the errors of its fields', function () {
    Livewire::test(Login::class)
        ->call('submit')
        ->assertSeeHtmlInOrder([
            'name="identifier"',
            '-identifier-error"',
            'aria-invalid="true"',
            e(__('validation.required', ['attribute' => Guardian::getIdentifierType()->label()])),
            'name="password"',
            '-password-error"',
            'aria-invalid="true"',
            e(__('validation.required', ['attribute' => 'password'])),
        ]);
});

test('the link to reset the password comes after the password', function () {
    $this->get('/login')->assertOk()->assertSeeInOrder(['name="password"', 'Forgot your password?', 'name="remember"'], false);
});

test('the links lead to their pages', function (string $page, string $text, string $path) {
    $this->get($page)->assertOk()->assertSeeInOrder(['href="'.url($path).'"', __($text)], false);
})->with([
    'login to register' => ['/login', 'Register', '/register'],
    'login to forgot password' => ['/login', 'Forgot your password?', '/forgot-password'],
    'register to login' => ['/register', 'Log in', '/login'],
    'forgot password to login' => ['/forgot-password', 'Log in', '/login'],
]);

test('each page focuses its first field', function (string $page, string $field) {
    expect(Str::match('/<input[^>]*name="(\w+)"[^>]*autofocus/', $this->get($page)->assertOk()->getContent()))->toBe($field);
})->with([
    'login' => ['/login', 'identifier'],
    'register' => ['/register', 'name'],
    'forgot password' => ['/forgot-password', 'identifier'],
]);

test('the identifier shows its field', function (?IdentifierType $identifier, array $seen, array $unseen) {
    if ($identifier instanceof IdentifierType) {
        Guardian::registerIdentifiers($identifier::class);
        Guardian::getCurrentOrDefaultFortress()->identifierType($identifier);
    }

    $response = $this->get('/login')->assertOk()->assertSee('name="identifier"', false);

    foreach ($seen as $html) {
        $response->assertSee($html, false);
    }

    foreach ($unseen as $html) {
        $response->assertDontSee($html, false);
    }
})->with([
    'email' => [null, ['Email', 'type="email"', 'inputmode="email"', 'placeholder="email@example.com"'], []],
    'cpf' => [CpfIdentifier::Cpf, ['CPF', 'type="text"', 'inputmode="numeric"', 'placeholder="000.000.000-00"', 'x-mask="999.999.999-99"'], ['email@example.com']],
]);

test('the register page', function () {
    $this->assertRendersInBothLanguages(fn () => $this->get('/register'), [
        'Create an account',
        'Enter your details to get started',
        // Not 'Name', which the attributeName of tallkit's spinners shows in any language.
        'Confirm password',
        'Create account',
        'Already have an account?',
    ]);
});

test('register asks for the email only when it is not the identifier', function () {
    $this->get('/register')->assertOk()->assertDontSee('name="email"', false);

    Guardian::getCurrentOrDefaultFortress()->identifierType('username');

    $this->get('/register')->assertOk()->assertSee('name="email"', false);
});

test('register tells the browser what each field is', function () {
    Guardian::getCurrentOrDefaultFortress()->identifierType('username');

    $this->get('/register')->assertOk()->assertSeeInOrder([
        'name="name"',
        'autocomplete="name"',
        'name="identifier"',
        'autocomplete="username"',
        'type="email"',
        'name="email"',
        'inputmode="email"',
        'autocomplete="email"',
        'type="password"',
        'name="password"',
        'autocomplete="new-password"',
        'type="password"',
        'name="password_confirmation"',
        'autocomplete="new-password"',
    ], false);
});

test('the forgot password page', function () {
    $this->assertRendersInBothLanguages(fn () => $this->get('/forgot-password'), [
        'Forgot your password?',
        "Enter your email address and we'll send you a password reset link.",
        'Send reset link',
        'Remembered your password?',
    ]);
});

test('forgot password tells what the identifier is', function () {
    Guardian::registerIdentifiers(CpfIdentifier::class);
    Guardian::getCurrentOrDefaultFortress()->identifierType(CpfIdentifier::Cpf);

    $this->get('/forgot-password')->assertOk()->assertSee(CpfIdentifier::Cpf->forgotPasswordDescription());
});

test('the reset password page', function () {
    $user = $this->createUser();
    $token = Password::broker()->createToken($user);

    $this->assertRendersInBothLanguages(fn () => $this->get(Guardian::getResetPasswordUrl($token, $user)), [
        'Reset your password',
        'Choose a new password for your account',
        'New password',
        'Confirm new password',
        'Reset password',
    ]);
});

test('reset password tells the browser what each field is', function () {
    Livewire::test(ResetPassword::class, ['token' => 'token', 'identifier' => ''])->assertSeeHtmlInOrder([
        'name="identifier"',
        'autocomplete="username"',
        'type="password"',
        'name="password"',
        'autocomplete="new-password"',
        'type="password"',
        'name="password_confirmation"',
        'autocomplete="new-password"',
    ]);
});

test('reset password focuses the identifier while it is empty', function () {
    $focused = fn (string $identifier) => Str::match(
        '/<input[^>]*name="(\w+)"[^>]*autofocus/',
        Livewire::test(ResetPassword::class, ['token' => 'token', 'identifier' => $identifier])->html(),
    );

    expect($focused(''))->toBe('identifier');
    expect($focused('ana@example.com'))->toBe('password');
});

test('reset password tells a link cut short', function () {
    Livewire::test(ResetPassword::class, ['token' => '', 'identifier' => 'ana@example.com'])
        ->set('password', 'new-password-123')
        ->set('password_confirmation', 'new-password-123')
        ->call('submit')
        ->assertHasErrors('token')
        ->assertSeeHtmlInOrder(['<form', e(__('validation.required', ['attribute' => 'token'])), 'name="identifier"', '</form>']);
});

test('each page has a heading and its title before the name of the application', function () {
    config(['app.name' => 'Acme']);

    $this->get('/login')->assertOk()
        ->assertSee('<html lang="en"', false)
        ->assertSee('<title>Log in - Acme</title>', false)
        ->assertSeeInOrder(['<h1', 'Log in', '</h1>'], false);
    $this->get('/register')->assertOk()->assertSee('<title>Create an account - Acme</title>', false)->assertSee('<h1', false);
    $this->get('/forgot-password')->assertSee('<title>Forgot your password? - Acme</title>', false);

    app()->setLocale('pt_BR');

    $this->get('/login')
        ->assertSee('<html lang="pt-BR"', false)
        ->assertSee('<title>'.__('Log in').' - Acme</title>', false);
});

test('a refused submit shows no toast of its own', function () {
    $this->get('/login')->assertOk()->assertSee('\u0022toast\u0022:false', false);
});

test('a status is shown above the form in its variant', function (?string $type, string $role) {
    // tallkit alerts only once the session has started, as it has on a request.
    $this->withSession([]);
    Status::flash('Check your inbox.', $type);

    $this->get('/login')->assertOk()->assertSeeInOrder([
        "role=\"{$role}\"",
        'Check your inbox.',
        'name="identifier"',
    ], false);
})->with([
    'success' => ['success', 'status'],
    'info' => ['info', 'status'],
    'without a type' => [null, 'status'],
    'warning' => ['warning', 'alert'],
    'danger' => ['danger', 'alert'],
    'error' => ['error', 'alert'],
]);

test('a status is shown escaped', function () {
    $this->withSession([]);
    Status::flash('<b>Check your inbox</b>');

    $this->get('/login')->assertOk()
        ->assertSee('&lt;b&gt;Check your inbox&lt;/b&gt;', false)
        ->assertDontSee('<b>Check your inbox</b>', false);
});

test('the split layout', function () {
    $this->get('/login')->assertOk()->assertDontSee('lg:grid-cols-2', false);

    Guardian::getCurrentOrDefaultFortress()->layout('guardian::layouts.split');

    $this->get('/login')->assertOk()->assertSee('lg:grid-cols-2', false)->assertSee('name="identifier"', false);
});

test('the split layout places the top slot above the title', function () {
    Guardian::getCurrentOrDefaultFortress()
        ->layout('guardian::layouts.split')
        ->slot('login.top', 'top', livewire: fn (): string => '<p>slot: top</p>');

    $this->get('/login')->assertOk()->assertSeeInOrder(['lg:grid-cols-2', 'slot: top', '<h1', 'name="identifier"'], false);
});
