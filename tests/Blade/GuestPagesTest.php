<?php

namespace Datalogix\Guardian\Tests\Blade;

use Datalogix\Guardian\Contracts\IdentifierType;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Livewire\Pages\Login;
use Datalogix\Guardian\Framework\Livewire\Pages\ResetPassword;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Status;
use Datalogix\Guardian\Testing\Fixtures\Enums\CpfIdentifier;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Vite;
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
    $this->get('/login')->assertOk()->assertSeeInOrder([
        'wire:submit="submit"',
        'name="identifier"',
        'wire:model="identifier"',
        'autocomplete="username"',
        'required',
        'autofocus',
        'name="password"',
        'type="password"',
        'autocomplete="current-password"',
        'required',
        'name="remember"',
        'type="checkbox"',
        'wire:model="remember"',
        'type="submit"',
    ], false);
});

test('login shows the errors under their fields', function () {
    Livewire::test(Login::class)
        ->call('submit')
        ->assertSeeHtmlInOrder([
            'aria-describedby="identifier-error"',
            'id="identifier-error"',
            'role="alert"',
            e(__('validation.required', ['attribute' => Guardian::getIdentifierType()->label()])),
            'aria-describedby="password-error"',
            'id="password-error"',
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

    $response = $this->get('/login')->assertOk();

    foreach ($seen as $html) {
        $response->assertSee($html, false);
    }

    foreach ($unseen as $html) {
        $response->assertDontSee($html, false);
    }
})->with([
    'email' => [null, ['Email', 'type="email"', 'inputmode="email"', 'autocomplete="username"', 'placeholder="email@example.com"'], ['x-mask']],
    'cpf' => [CpfIdentifier::Cpf, ['CPF', 'type="text"', 'inputmode="numeric"', 'placeholder="000.000.000-00"', 'x-mask="999.999.999-99"'], ['email@example.com']],
]);

test('the register page', function () {
    $this->assertRendersInBothLanguages(fn () => $this->get('/register'), [
        'Create an account',
        'Enter your details to get started',
        'Name',
        'Confirm password',
        'Create account',
        'Already have an account?',
    ]);
});

test('register tells the browser what each field is', function () {
    Guardian::getCurrentOrDefaultFortress()->identifierType('username');

    $this->get('/register')->assertOk()->assertSeeInOrder([
        'name="name"',
        'autocomplete="name"',
        'name="identifier"',
        'autocomplete="username"',
        'name="email"',
        'type="email"',
        'autocomplete="email"',
        'inputmode="email"',
        'name="password"',
        'type="password"',
        'autocomplete="new-password"',
        'name="password_confirmation"',
        'type="password"',
        'autocomplete="new-password"',
    ], false);
});

test('register asks for the email only when it is not the identifier', function () {
    $this->get('/register')->assertOk()->assertDontSee('name="email"', false);

    Guardian::getCurrentOrDefaultFortress()->identifierType('username');

    $this->get('/register')->assertOk()->assertSee('name="email"', false);
});

test('a status is shown above the card in its variant', function (?string $type, string $role, string $class) {
    Status::flash('Check your inbox.', $type);

    $response = $this->get('/login')->assertOk()->assertSeeInOrder([
        "role=\"{$role}\"",
        $class,
        'Check your inbox.',
        'name="identifier"',
    ], false);

    // The alert goes in the region that is always there, without a live region of its own.
    expect(substr_count($response->getContent(), 'role="'))->toBe(1);
})->with([
    'success' => ['success', 'status', 'bg-emerald-50'],
    'info' => ['info', 'status', 'bg-emerald-50'],
    'without a type' => [null, 'status', 'bg-emerald-50'],
    'warning' => ['warning', 'status', 'bg-amber-50'],
    'danger' => ['danger', 'alert', 'bg-red-50'],
    'error' => ['error', 'alert', 'bg-red-50'],
]);

test('a status is shown escaped', function () {
    Status::flash('<b>Check your inbox</b>');

    $this->get('/login')->assertOk()
        ->assertSee('&lt;b&gt;Check your inbox&lt;/b&gt;', false)
        ->assertDontSee('<b>Check your inbox</b>', false);
});

test('the status region is there without a status', function () {
    $this->get('/login')->assertOk()->assertSee('role="status"', false);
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
        'name="password"',
        'type="password"',
        'autocomplete="new-password"',
        'name="password_confirmation"',
        'type="password"',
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
        // In the form, which takes the focus there, as the error has no field.
        ->assertSeeHtmlInOrder(['<form', 'role="alert"', 'tabindex="-1"', 'name="identifier"', '</form>'])
        ->assertSee(__('validation.required', ['attribute' => 'token']));
});

test('the split layout', function () {
    Guardian::getCurrentOrDefaultFortress()->layout('guardian::layouts.split');

    $this->get('/login')->assertOk()->assertSee('lg:grid-cols-2', false)->assertSee('name="identifier"', false);
});

test('the split layout places the top slot in the card', function () {
    Guardian::getCurrentOrDefaultFortress()
        ->layout('guardian::layouts.split')
        ->slot('login.top', 'top', livewire: fn (): string => '<p>slot: top</p>');

    $this->get('/login')->assertOk()->assertSeeInOrder(['lg:grid-cols-2', 'max-w-sm', 'slot: top', '<h1'], false);
});

test('each page has a heading and its title before the name of the application', function () {
    config(['app.name' => 'Acme']);

    $this->get('/login')->assertOk()
        ->assertSee('<html lang="en">', false)
        ->assertSee('<title>Log in - Acme</title>', false)
        ->assertSeeInOrder(['<h1', 'Log in', '</h1>'], false);
    $this->get('/register')->assertSee('<title>Create an account - Acme</title>', false);
    $this->get('/forgot-password')->assertSee('<title>Forgot your password? - Acme</title>', false);

    app()->setLocale('pt_BR');

    $this->get('/login')
        ->assertSee('<html lang="pt-BR">', false)
        ->assertSee('<title>'.__('Log in').' - Acme</title>', false);
});

test('the layouts load no assets unless configured', function () {
    $this->get('/login')->assertOk()->assertDontSee('app.css', false);
});

test('the layouts load no assets until they are built', function () {
    Vite::useHotFile(storage_path('framework/missing-vite.hot'));
    Vite::useBuildDirectory('missing-build');
    config(['guardian.livewire.assets' => ['resources/css/app.css']]);

    $this->get('/login')->assertOk()->assertDontSee('app.css', false);
});

test('the layouts load the built assets with vite', function () {
    $manifest = public_path('testing-build/manifest.json');
    File::ensureDirectoryExists(dirname($manifest));
    File::put($manifest, json_encode(['resources/css/app.css' => ['file' => 'assets/app-123.css', 'src' => 'resources/css/app.css', 'isEntry' => true]]));
    Vite::useHotFile(storage_path('framework/missing-vite.hot'));
    Vite::useBuildDirectory('testing-build');
    config(['guardian.livewire.assets' => ['resources/css/app.css']]);

    try {
        $this->get('/login')->assertOk()->assertSee('testing-build/assets/app-123.css', false);
    } finally {
        File::deleteDirectory(dirname($manifest));
    }
});

test('the layouts load the configured assets with vite', function () {
    $hotFile = storage_path('framework/testing-vite.hot');
    File::put($hotFile, 'http://localhost:5173');
    Vite::useHotFile($hotFile);
    config(['guardian.livewire.assets' => ['resources/css/app.css']]);

    try {
        $this->get('/login')->assertOk()->assertSee('http://localhost:5173/resources/css/app.css', false);
    } finally {
        File::delete($hotFile);
    }
});
