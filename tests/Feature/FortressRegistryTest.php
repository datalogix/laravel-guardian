<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Exceptions\FortressRegistryConfigurationException;
use Datalogix\Guardian\Exceptions\FrameworkConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Livewire\Livewire;

test('registering a duplicate id fails', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('default')->default());

    expect(fn () => $registry->register(Fortress::make()->id('default')))
        ->toThrow(FortressRegistryConfigurationException::class, FortressRegistryConfigurationException::duplicate('default')->getMessage());
});

test('registering once sealed fails until reset', function () {
    $registry = new FortressRegistry;
    $registry->seal();

    expect(fn () => $registry->register(Fortress::make()->basic()))
        ->toThrow(FortressRegistryConfigurationException::class, FortressRegistryConfigurationException::registeredTooLate('default')->getMessage());

    $registry->reset();
    $registry->register(Fortress::make()->basic());

    expect($registry->all())->toHaveCount(1);
});

test('get default throws when none is set', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('main'));

    expect(fn (): Fortress => $registry->getDefault())
        ->toThrow(FortressRegistryConfigurationException::class, FortressRegistryConfigurationException::noDefault()->getMessage());
});

test('the default fortress is current again on the manager of the next request', function () {
    $fortress = Fortress::make()->basic('next-request')->default();
    $this->app->instance(FortressRegistry::class, $registry = new FortressRegistry);
    $registry->register($fortress);

    // "guardian" is scoped: Octane and queue workers build a new manager for every request.
    $this->app->forgetScopedInstances();

    expect(app('guardian')->getCurrentFortress())->toBe($fortress);
});

test('registering defaults again leaves no old fortress behind', function () {
    $this->app->instance(FortressRegistry::class, $registry = new FortressRegistry);
    $registry->register(Fortress::make()->basic('first')->default());
    $registry->reset();
    $registry->register($second = Fortress::make()->basic('second')->default());

    $this->app->forgetScopedInstances();

    expect(app('guardian')->getCurrentFortress())->toBe($second);
});

test('get falls back to the default when no id given', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('default')->default());

    expect($registry->get()->getId())->toBe('default');
});

test('get finds by id', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('default')->default());
    $registry->register(Fortress::make()->id('admin'));

    expect($registry->get('admin')->getId())->toBe('admin');
});

test('get finds only the exact id', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('default')->default());
    $registry->register(Fortress::make()->id('my-admin'));

    expect(fn (): Fortress => $registry->get('MyAdmin'))
        ->toThrow(FortressRegistryConfigurationException::class, FortressRegistryConfigurationException::unknown('MyAdmin', ['default', 'my-admin'])->getMessage());
});

test('get fails for an id nobody registered', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('default')->default());

    expect(fn (): Fortress => $registry->get('missing'))
        ->toThrow(FortressRegistryConfigurationException::class, FortressRegistryConfigurationException::unknown('missing', ['default'])->getMessage());
});

test('reset clears the registry', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('default')->default());

    $registry->reset();

    expect($registry->all())->toBe([]);
});

test('reset forgets the default it found', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('default')->default());
    $registry->getDefault();

    $registry->reset();
    $registry->register(Fortress::make()->id('main'));

    expect($registry->findDefault())->toBeNull();
});

test('the default closure is read once on registering', function () {
    $isDefault = true;
    $fortress = Fortress::make()->id('main')->default(function () use (&$isDefault): bool {
        return $isDefault;
    });

    (new FortressRegistry)->register($fortress);
    $isDefault = false;

    expect($fortress->isDefault())->toBeTrue();
});

test('registering hands the fortress to its front-end', function () {
    $registry = new FortressRegistry;
    $registry->register($fortress = Fortress::make()->basic()->livewire()->middleware(['registry-persistent'], isPersistent: true));

    expect(Livewire::getPersistentMiddleware())->toContain('registry-persistent');
    expect(fn (): Fortress => $fortress->middleware(['too-late'], isPersistent: true))
        ->toThrow(FrameworkConfigurationException::class, FrameworkConfigurationException::persistentMiddlewareTooLate('default')->getMessage());
})->group('livewire');
