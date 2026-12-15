<?php

namespace Datalogix\Guardian\Tests\Feature\Framework;

use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Exceptions\FrameworkConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Inertia\InertiaAdapter;
use Datalogix\Guardian\Framework\Livewire\LivewireAdapter;
use Datalogix\Guardian\Framework\Livewire\Pages\ConfirmPassword;
use Datalogix\Guardian\Framework\Livewire\Pages\EmailVerificationPrompt;
use Datalogix\Guardian\Framework\Livewire\Pages\ForgotPassword;
use Datalogix\Guardian\Framework\Livewire\Pages\Login;
use Datalogix\Guardian\Framework\Livewire\Pages\Register;
use Datalogix\Guardian\Framework\Livewire\Pages\ResetPassword;
use Datalogix\Guardian\Http\Controllers\LogoutController;
use Datalogix\Guardian\Http\Controllers\VerifyEmailController;
use Datalogix\Guardian\Tests\Fixtures\Adapters\UninstalledInertiaAdapter;
use Datalogix\Guardian\Tests\Fixtures\Adapters\UninstalledLivewireAdapter;
use Inertia\Inertia;
use Livewire\Livewire;

test('each adapter knows its framework and package', function () {
    expect((new LivewireAdapter)->framework())->toBe(Framework::Livewire);
    expect((new LivewireAdapter)->package())->toBe('livewire/livewire');
    expect((new InertiaAdapter)->framework())->toBe(Framework::Inertia);
    expect((new InertiaAdapter)->package())->toBe('inertiajs/inertia-laravel');
});

test('each bundled adapter is installed only with its package', function () {
    expect(app(LivewireAdapter::class)->isInstalled())->toBe(class_exists(Livewire::class));
    expect(app(InertiaAdapter::class)->isInstalled())->toBe(class_exists(Inertia::class));
});

test('an adapter refuses to provide pages when its package is missing', function (string $adapter, Framework $framework, string $package) {
    expect(fn () => (new $adapter)->pageAction('login'))
        ->toThrow(FrameworkConfigurationException::class, FrameworkConfigurationException::missingDependency($framework, $package)->getMessage());
})->with([
    'livewire' => [UninstalledLivewireAdapter::class, Framework::Livewire, 'livewire/livewire'],
    'inertia' => [UninstalledInertiaAdapter::class, Framework::Inertia, 'inertiajs/inertia-laravel'],
]);

// Livewire is installed here, so only the adapter saying it is not keeps the middleware away from it.
test('a missing livewire is not told about the fortress', function () {
    // Livewire keeps its persistent middleware in a static list, for the whole run: a name of this test alone.
    $fortress = Fortress::make()->id('plain')->basic()->middleware(['uninstalled-livewire-only'], isPersistent: true);

    (new UninstalledLivewireAdapter)->prepareFortress($fortress);

    expect(Livewire::getPersistentMiddleware())->not->toContain('uninstalled-livewire-only');
})->group('livewire');

test('the livewire adapter lists the component of every enabled page', function () {
    $fortress = Fortress::make()->livewire()->product('pages');

    $this->assertEqualsCanonicalizing(
        [Login::class, Register::class, ForgotPassword::class, ResetPassword::class, ConfirmPassword::class, EmailVerificationPrompt::class],
        array_values((new LivewireAdapter)->components($fortress)),
    );
})->group('livewire');

test('the livewire adapter only registers the components of enabled features', function () {
    $fortress = Fortress::make()->livewire()->id('login-only')->login();

    expect(array_values((new LivewireAdapter)->components($fortress)))->toBe([Login::class]);
})->group('livewire');

test('the livewire adapter ignores the route actions that are not livewire components', function () {
    $fortress = Fortress::make()->livewire()->id('mixed')
        ->login(routeAction: fn (): string => 'a closure')
        ->registration(routeAction: LogoutController::class)
        ->passwordReset(
            forgotPasswordRouteAction: [VerifyEmailController::class, '__invoke'],
            resetPasswordRouteAction: false,
        )
        ->logout();

    expect((new LivewireAdapter)->components($fortress))->toBe([]);
})->group('livewire');

test('the default redirect is a plain http redirect', function () {
    $adapter = new UninstalledLivewireAdapter;

    expect($adapter->redirect('/to')->getTargetUrl())->toBe(url('/to'));

    session()->put('url.intended', url('/back-to'));
    expect($adapter->redirect('/to', intended: true)->getTargetUrl())->toBe(url('/back-to'));
});
