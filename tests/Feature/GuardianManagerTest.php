<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Events\ServingGuardian;
use Datalogix\Guardian\Exceptions\FacadeConfigurationException;
use Datalogix\Guardian\Exceptions\FortressRegistryConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Framework\FrameworkResolver;
use Datalogix\Guardian\GuardianManager;
use Datalogix\Guardian\Tests\Fixtures\Pages\AcmeLogin;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use ValueError;

test('register fortress adds it to the registry', function () {
    app(FortressRegistry::class)->reset();

    app('guardian')->registerFortress(Fortress::make()->id('extra')->default());

    expect(array_keys(app('guardian')->getFortresses()))->toBe(['extra']);
});

test('a fortress registered once guardian booted fails', function () {
    expect(fn () => app('guardian')->registerFortress(Fortress::make()->id('extra')))
        ->toThrow(FortressRegistryConfigurationException::class, FortressRegistryConfigurationException::registeredTooLate('extra')->getMessage());
});

test('get current or default fortress falls back to the default', function () {
    $manager = app('guardian');
    // The provider starts each manager on the default one.
    $manager->setCurrentFortress(null);

    expect($manager->getCurrentOrDefaultFortress())->toBe($manager->getDefaultFortress());
});

test('boot current fortress dispatches serving guardian', function () {
    Event::fake([ServingGuardian::class]);

    app('guardian')->bootCurrentFortress();

    Event::assertDispatched(ServingGuardian::class, fn (ServingGuardian $event): bool => $event->fortress === app('guardian')->getCurrentOrDefaultFortress());
});

test('boot current fortress only boots once', function () {
    $manager = app('guardian');

    $manager->bootCurrentFortress();

    Event::fake([ServingGuardian::class]);

    $manager->bootCurrentFortress();

    Event::assertNotDispatched(ServingGuardian::class);
});

test('a fortress whose serving listener throws boots again on the next call', function () {
    $manager = app('guardian');
    $calls = 0;
    Event::listen(ServingGuardian::class, function () use (&$calls): void {
        if (++$calls === 1) {
            throw new RuntimeException('Not ready yet.');
        }
    });

    expect(fn () => $manager->bootCurrentFortress())->toThrow(RuntimeException::class, 'Not ready yet.');

    $manager->bootCurrentFortress();
    $manager->bootCurrentFortress();

    expect($calls)->toBe(2);
});

test('a callback runs as another fortress and the booted one comes back as it was', function () {
    $manager = app('guardian');
    $manager->bootCurrentFortress();
    $previous = $manager->getCurrentFortress();
    $other = Fortress::make()->id('other');

    expect($manager->withCurrentFortress($other, fn () => $manager->getCurrentFortress()->getId()))->toBe('other');
    expect($manager->getCurrentFortress())->toBe($previous);

    Event::fake([ServingGuardian::class]);
    $manager->bootCurrentFortress();

    Event::assertNotDispatched(ServingGuardian::class);
});

test('serving registers a listener for the serving guardian event', function () {
    $called = false;
    app('guardian')->serving(function () use (&$called): void {
        $called = true;
    });

    event(new ServingGuardian(app('guardian')->getDefaultFortress()));

    expect($called)->toBeTrue();
});

test('calls are forwarded to the current fortress', function () {
    expect(app('guardian')->getId())->toBe('default');
});

test('configuration methods are not forwarded', function () {
    expect(fn () => app('guardian')->layout('custom'))
        ->toThrow(FacadeConfigurationException::class, FacadeConfigurationException::configurationMethodCalled('layout')->getMessage());
});

test('loading the helpers again keeps the function of the application', function () {
    // An application, or another package, may declare guardian() first: the file must not redeclare it.
    require dirname(__DIR__, 2).'/src/helpers.php';

    expect(guardian())->toBe(app('guardian'));
});

test('setting the same fortress again does not serve it twice', function () {
    $manager = app('guardian');

    $manager->bootCurrentFortress();

    Event::fake([ServingGuardian::class]);

    $manager->setCurrentFortress($manager->getCurrentOrDefaultFortress());
    $manager->bootCurrentFortress();

    Event::assertNotDispatched(ServingGuardian::class);
});

test('a serving listener booting the fortress again is not served twice', function () {
    $manager = app('guardian');
    $calls = 0;
    Event::listen(ServingGuardian::class, function () use ($manager, &$calls): void {
        if (++$calls === 1) {
            $manager->bootCurrentFortress();
        }
    });

    $manager->bootCurrentFortress();

    expect($calls)->toBe(1);
});

test('the previous fortress comes back when the callback throws', function () {
    $manager = app('guardian');
    $previous = $manager->getCurrentFortress();

    expect(fn () => $manager->withCurrentFortress(Fortress::make()->id('other'), fn () => throw new RuntimeException('Failed.')))
        ->toThrow(RuntimeException::class, 'Failed.');
    expect($manager->getCurrentFortress())->toBe($previous);
});

test('a fortress not booted before the callback is still served after it', function () {
    Event::fake([ServingGuardian::class]);
    $manager = app('guardian');

    $manager->withCurrentFortress(Fortress::make()->id('other'), fn () => $manager->bootCurrentFortress());
    $manager->bootCurrentFortress();

    Event::assertDispatchedTimes(ServingGuardian::class, 2);
    Event::assertDispatched(ServingGuardian::class, fn (ServingGuardian $event): bool => $event->fortress === $manager->getDefaultFortress());
});

test('pages of a front-end that is not one fail', function () {
    expect(fn () => app('guardian')->registerPages('vue', []))->toThrow(ValueError::class);
});

test('component names given with the pages of livewire are ignored', function () {
    app('guardian')->registerPages(Framework::Livewire, ['ping' => AcmeLogin::class], ['ping' => 'Ping']);

    expect(app(FrameworkResolver::class)->adapter(Framework::Livewire)->findPageFor(AcmeLogin::class))->toBe('ping');
});

test('a macro of the manager wins over a configuration method of the fortress', function () {
    GuardianManager::macro('layout', fn (): string => 'manager');

    try {
        expect(app('guardian')->layout())->toBe('manager');
    } finally {
        // Macros are static: the next tests would get it too.
        GuardianManager::flushMacros();
    }
});
