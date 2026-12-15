<?php

namespace Datalogix\Guardian\Tests\Feature\Concerns;

use Closure;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Livewire\Layout;
use Datalogix\Guardian\Testing\Fixtures\Plugins\DashboardPlugin;

test('the layout given with a page is only its own', function (Closure $configure, string $page) {
    $fortress = $configure(Fortress::make()->product());
    $pages = ['login', 'register', 'confirm-password', 'forgot-password', 'reset-password', 'email-verification-prompt'];

    expect(array_filter(array_combine($pages, array_map($fortress->getLayoutForPage(...), $pages))))->toBe([$page => Layout::Split->value]);
})->with([
    'login' => [fn (Fortress $fortress): Fortress => $fortress->login(layout: Layout::Split), 'login'],
    'register' => [fn (Fortress $fortress): Fortress => $fortress->registration(layout: Layout::Split), 'register'],
    'confirm password' => [fn (Fortress $fortress): Fortress => $fortress->passwordConfirmation(layout: Layout::Split), 'confirm-password'],
    'forgot password' => [fn (Fortress $fortress): Fortress => $fortress->passwordReset(forgotPasswordLayout: Layout::Split), 'forgot-password'],
    'reset password' => [fn (Fortress $fortress): Fortress => $fortress->passwordReset(resetPasswordLayout: Layout::Split), 'reset-password'],
    'email verification prompt' => [fn (Fortress $fortress): Fortress => $fortress->emailVerification(promptLayout: Layout::Split), 'email-verification-prompt'],
]);

test('the layout of a page turned off is kept', function () {
    $fortress = Fortress::make()->basic()->registration(false, layout: 'card');

    expect($fortress->getLayoutForPage('register'))->toBe('card');
});

test('layout is unset by default', function () {
    expect(Fortress::make()->getLayout())->toBeNull();
});

test('layout can be overridden globally and per page', function () {
    $fortress = Fortress::make()->layout(Layout::Split);

    expect($fortress->getLayout())->toBe(Layout::Split->value);
    expect($fortress->getLayoutForPage('login'))->toBe(Layout::Split->value);

    $fortress->layoutForPage('login', Layout::Simple);

    expect($fortress->getLayoutForPage('login'))->toBe(Layout::Simple->value);
    expect($fortress->getLayoutForPage('register'))->toBe(Layout::Split->value);

    $fortress->withoutLayoutForPage('login');

    expect($fortress->getLayoutForPage('login'))->toBe(Layout::Split->value);
});

test('the account pages get the authenticated layout once logged in', function () {
    $fortress = Fortress::make()->layout(Layout::Split)->authenticatedLayout('layouts.app')->plugin(DashboardPlugin::make());

    expect($fortress->getLayoutForPage('dashboard'))->toBe('layouts.app');
    expect($fortress->getLayoutForPage('dashboard', isAuthenticated: false))->toBe(Layout::Split->value);
    expect($fortress->getLayoutForPage('login'))->toBe(Layout::Split->value);

    $fortress->layoutForPage('dashboard', Layout::Simple);

    expect($fortress->getLayoutForPage('dashboard'))->toBe(Layout::Simple->value);
});

test('null keeps the layouts set before', function () {
    $fortress = Fortress::make()->layout(Layout::Split)->authenticatedLayout('layouts.app')->plugin(DashboardPlugin::make())
        ->layout(null)
        ->authenticatedLayout(null);

    expect($fortress->getLayout())->toBe(Layout::Split->value);
    expect($fortress->getLayoutForPage('dashboard'))->toBe('layouts.app');
});

test('the layouts can be removed', function () {
    $fortress = Fortress::make()->layout(Layout::Split)->authenticatedLayout('layouts.app')->plugin(DashboardPlugin::make())
        ->withoutAuthenticatedLayout();

    expect($fortress->getLayoutForPage('dashboard'))->toBe(Layout::Split->value);

    $fortress->withoutLayout();

    expect($fortress->getLayout())->toBeNull();
    expect($fortress->getLayoutForPage('dashboard'))->toBeNull();
    expect($fortress->hasLayouts())->toBeFalse();
});

test('a page no feature shows keeps the login layout', function () {
    $fortress = Fortress::make()->basic()->layout(Layout::Split)->authenticatedLayout('layouts.app');

    expect($fortress->usesAuthenticatedLayout('unknown-page'))->toBeFalse();
    expect($fortress->getLayoutForPage('unknown-page'))->toBe(Layout::Split->value);
});

test('any layout given makes the fortress have layouts', function (Closure $configure) {
    $fortress = Fortress::make();

    expect($fortress->hasLayouts())->toBeFalse();
    expect($configure($fortress)->hasLayouts())->toBeTrue();
})->with([
    'layout' => [fn (Fortress $fortress): Fortress => $fortress->layout(Layout::Split)],
    'authenticated layout' => [fn (Fortress $fortress): Fortress => $fortress->authenticatedLayout('layouts.app')],
    'layout for a page' => [fn (Fortress $fortress): Fortress => $fortress->layoutForPage('login', Layout::Split)],
]);

test('a layout for a page taken back leaves no layouts', function () {
    $fortress = Fortress::make()->layoutForPage('login', Layout::Split)->withoutLayoutForPage('login');

    expect($fortress->hasLayouts())->toBeFalse();
});
