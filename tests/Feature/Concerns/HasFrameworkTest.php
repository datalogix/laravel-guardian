<?php

namespace Datalogix\Guardian\Tests\Feature\Concerns;

use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Inertia\Controllers\LoginController;
use Datalogix\Guardian\Framework\Inertia\InertiaAdapter;
use Datalogix\Guardian\Framework\Livewire\LivewireAdapter;
use Datalogix\Guardian\Framework\Livewire\Pages\Login as LivewireLogin;

test('the framework defaults to the config value', function (Framework|string $config, Framework $framework) {
    config(['guardian.framework' => $config]);

    expect(Fortress::make()->getFramework())->toBe($framework);
})->with([
    'inertia' => [Framework::Inertia, Framework::Inertia],
    'livewire' => [Framework::Livewire, Framework::Livewire],
    'a string' => ['livewire', Framework::Livewire],
]);

test('a fortress has no framework options by default', function () {
    expect(Fortress::make()->getFrameworkOption('folder'))->toBeNull();
    expect(Fortress::make()->getFrameworkOption('folder', 'fallback'))->toBe('fallback');
});

test('inertia keeps its options on the fortress', function () {
    $fortress = Fortress::make()->inertia(folder: 'Admin', pages: ['login' => 'Auth/Entrar']);

    expect($fortress->getFramework())->toBe(Framework::Inertia);
    expect($fortress->getFrameworkOption('folder'))->toBe('Admin');
    expect($fortress->getFrameworkOption('pages'))->toBe(['login' => 'Auth/Entrar']);
});

test('livewire keeps its options on the fortress', function () {
    $fortress = Fortress::make()->livewire(views: 'admin.auth');

    expect($fortress->getFramework())->toBe(Framework::Livewire);
    expect($fortress->getFrameworkOption('views'))->toBe('admin.auth');
});

test('options that were not given are not kept', function () {
    expect(Fortress::make()->inertia()->getFrameworkOption('folder', 'fallback'))->toBe('fallback');
    expect(Fortress::make()->inertia()->getFrameworkOption('pages', 'fallback'))->toBe('fallback');
    expect(Fortress::make()->livewire()->getFrameworkOption('views', 'fallback'))->toBe('fallback');
});

test('choosing another framework replaces the options', function () {
    expect(Fortress::make()->inertia(folder: 'Admin')->livewire()->getFrameworkOption('folder'))->toBeNull();
    expect(Fortress::make()->livewire(views: 'admin.auth')->inertia()->getFrameworkOption('views'))->toBeNull();
});

test('the same framework again keeps the options given before', function () {
    $fortress = Fortress::make()
        ->inertia(pages: ['login' => 'Auth/Entrar'])
        ->inertia(folder: 'Admin', pages: ['register' => 'Auth/Cadastro'])
        ->inertia();

    expect($fortress->getFrameworkOption('pages'))->toBe(['login' => 'Auth/Entrar', 'register' => 'Auth/Cadastro']);
    expect($fortress->getFrameworkOption('folder'))->toBe('Admin');
    expect(Fortress::make()->livewire(views: 'admin.auth')->livewire()->getFrameworkOption('views'))->toBe('admin.auth');
});

test('the options can be given after a preset', function () {
    $fortress = Fortress::make()->basic('admin')->inertia(folder: 'Admin');

    expect($fortress->getFrameworkOption('folder'))->toBe('Admin');
    expect(app(InertiaAdapter::class)->componentFor('login', $fortress))->toBe('Admin/Login');
});

test('the framework can be chosen after the preset', function () {
    $inertia = Fortress::make()->basic('later')->inertia();
    $livewire = Fortress::make()->inertia()->basic('first')->livewire();

    expect($inertia->getLoginFeature()->getRouteAction())->toBe(LoginController::class);
    expect($livewire->getLoginFeature()->getRouteAction())->toBe(LivewireLogin::class);
})->group('livewire', 'inertia');

test('each fortress resolves the adapter of its own framework', function () {
    expect(Fortress::make()->inertia()->getFrameworkAdapter())->toBeInstanceOf(InertiaAdapter::class);
    expect(Fortress::make()->livewire()->getFrameworkAdapter())->toBeInstanceOf(LivewireAdapter::class);
});

test('a fortress keeps the framework it first read from the config', function () {
    config(['guardian.framework' => Framework::Livewire]);
    $fortress = Fortress::make();
    $fortress->getFramework();

    config(['guardian.framework' => Framework::Inertia]);

    expect($fortress->getFramework())->toBe(Framework::Livewire);
});
