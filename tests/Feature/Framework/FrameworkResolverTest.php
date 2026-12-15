<?php

namespace Datalogix\Guardian\Tests\Feature\Framework;

use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Exceptions\FrameworkConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Framework\AbstractFrameworkAdapter;
use Datalogix\Guardian\Framework\FrameworkAdapter;
use Datalogix\Guardian\Framework\FrameworkResolver;
use Datalogix\Guardian\Framework\Inertia\Controllers\LoginController;
use Datalogix\Guardian\Framework\Inertia\InertiaAdapter;
use Datalogix\Guardian\Framework\Livewire\LivewireAdapter;
use Datalogix\Guardian\Framework\Livewire\Pages\Login;
use Datalogix\Guardian\Tests\Fixtures\Adapters\UninstalledLivewireAdapter;

test('the adapter of the given framework', function () {
    $resolver = app(FrameworkResolver::class);

    expect($resolver->adapter(Framework::Livewire)->pageAction('login'))->toBe(Login::class);
    expect($resolver->adapter(Framework::Inertia)->pageAction('login'))->toBe(LoginController::class);
})->group('livewire', 'inertia');

test('the adapter falls back to the configured framework', function () {
    config(['guardian.framework' => Framework::Livewire]);

    $resolver = app(FrameworkResolver::class);

    expect($resolver->adapter()->pageAction('login'))->toBe(Login::class);

    config(['guardian.framework' => Framework::Inertia]);

    expect($resolver->adapter()->pageAction('login'))->toBe(LoginController::class);
})->group('livewire', 'inertia');

test('the framework is configured as a string', function () {
    config(['guardian.framework' => 'inertia']);

    expect(app(FrameworkResolver::class)->adapter())->toBeInstanceOf(InertiaAdapter::class);
})->group('inertia');

it('throws for an unregistered framework', function () {
    $resolver = new FrameworkResolver;

    expect(fn (): FrameworkAdapter => $resolver->adapter(Framework::Livewire))
        ->toThrow(FrameworkConfigurationException::class, FrameworkConfigurationException::noAdapter(Framework::Livewire)->getMessage());
});

it('throws when no framework can be determined', function (mixed $config) {
    config(['guardian.framework' => $config]);

    $resolver = app(FrameworkResolver::class);

    expect(fn () => $resolver->adapter())
        ->toThrow(FrameworkConfigurationException::class, FrameworkConfigurationException::unknown($config)->getMessage());
})->with([
    'an unknown name' => ['not-a-real-framework'],
    'not a string' => [['livewire']],
    'nothing' => [null],
]);

test('an adapter throws for an unknown page', function () {
    expect(fn () => app(FrameworkResolver::class)->adapter(Framework::Livewire)->pageAction('nope'))
        ->toThrow(FrameworkConfigurationException::class, FrameworkConfigurationException::unknownPage(Framework::Livewire, 'nope')->getMessage());
})->group('livewire');

test('the adapter of a class is the registered one when it is of that class', function () {
    $resolver = new FrameworkResolver;
    $resolver->register($replacement = new class extends LivewireAdapter {});

    expect($resolver->adapterOf(Framework::Livewire, LivewireAdapter::class))->toBe($replacement);
});

test('the adapter of a class is the one of the container when the registered one is not of that class', function () {
    $resolver = new FrameworkResolver;
    $resolver->register(new class extends AbstractFrameworkAdapter
    {
        public function framework(): Framework
        {
            return Framework::Livewire;
        }

        public function package(): string
        {
            return 'acme/front-end';
        }

        protected function requiredClass(): string
        {
            return self::class;
        }

        protected function bundledPages(): array
        {
            return [];
        }
    });

    expect($resolver->adapterOf(Framework::Livewire, LivewireAdapter::class))->toBe(app(LivewireAdapter::class));
    // None registered for Inertia in this resolver.
    expect($resolver->adapterOf(Framework::Inertia, InertiaAdapter::class))->toBe(app(InertiaAdapter::class));
});

test('registering an adapter again for a framework replaces the previous one', function () {
    $resolver = new FrameworkResolver;
    $resolver->register(new LivewireAdapter);
    $resolver->register($replacement = new UninstalledLivewireAdapter);

    expect($resolver->adapter(Framework::Livewire))->toBe($replacement);
});

test('an adapter of its own accepts every fortress unless it checks them', function () {
    app(FrameworkResolver::class)->register(new class extends AbstractFrameworkAdapter
    {
        public function framework(): Framework
        {
            return Framework::Inertia;
        }

        public function package(): string
        {
            return 'acme/front-end';
        }

        protected function requiredClass(): string
        {
            return self::class;
        }

        protected function bundledPages(): array
        {
            return ['login' => 'acme-login'];
        }
    });

    // A layout, which the bundled Inertia adapter refuses.
    $registry = new FortressRegistry;
    $registry->register($fortress = Fortress::make()->id('acme')->default()->inertia()->login()->layout('split'));

    $registry->validate();

    expect($fortress->getLoginFeature()->getRouteAction())->toBe('acme-login');
});
