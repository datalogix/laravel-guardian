<?php

namespace Datalogix\Guardian\Tests\Feature\Concerns;

use Datalogix\Guardian\Exceptions\GuardConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\Admin;
use Datalogix\Guardian\Testing\Fixtures\BareGuard;
use Datalogix\Guardian\Tests\Fixtures\BareGuardWithProvider;
use Datalogix\Guardian\Tests\Fixtures\BareUserProvider;
use Illuminate\Auth\RequestGuard;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Support\Facades\Auth;

function bareGuardFortress(): Fortress
{
    Auth::extend('bare', fn (): BareGuard => new BareGuard);
    config(['auth.guards.bare' => ['driver' => 'bare']]);

    return Fortress::make()->id('app')->guard('bare');
}

test('the guard defaults to web', function () {
    expect(Fortress::make()->getGuard())->toBe('web');
});

test('a null guard keeps the one set before', function () {
    expect(Fortress::make()->guard('admin')->guard(null)->getGuard())->toBe('admin');
});

test('a guard name of the max length is accepted', function () {
    expect(Fortress::make()->guard(str_repeat('a', 20))->getGuard())->toBe(str_repeat('a', 20));
});

test('the guard name cannot exceed the max length', function () {
    expect(fn (): Fortress => Fortress::make()->guard(str_repeat('a', 21)))
        ->toThrow(GuardConfigurationException::class, GuardConfigurationException::nameTooLong('(no id yet)', str_repeat('a', 21), 20)->getMessage());
});

test('user provider throws for a guard without get provider', function () {
    expect(fn (): UserProvider => bareGuardFortress()->getUserProvider())
        ->toThrow(GuardConfigurationException::class, GuardConfigurationException::noUserProvider('app', 'bare', BareGuard::class)->getMessage());
});

test('user provider throws for a guard with get provider but no provider', function () {
    Auth::viaRequest('providerless', fn (): null => null);
    config(['auth.guards.api' => ['driver' => 'providerless']]);

    expect(fn (): UserProvider => Fortress::make()->id('app')->guard('api')->getUserProvider())
        ->toThrow(GuardConfigurationException::class, GuardConfigurationException::noUserProvider('app', 'api', RequestGuard::class)->getMessage());
});

test('user model class throws for a guard without get provider', function () {
    expect(fn (): string => bareGuardFortress()->getUserModelClass())
        ->toThrow(GuardConfigurationException::class, GuardConfigurationException::noUserProvider('app', 'bare', BareGuard::class)->getMessage());
});

test('user model class throws for a provider without get model', function () {
    Auth::extend('bare-with-provider', fn (): BareGuardWithProvider => new BareGuardWithProvider);
    config(['auth.guards.bare-with-provider' => ['driver' => 'bare-with-provider']]);

    $fortress = Fortress::make()->id('app')->guard('bare-with-provider');

    expect($fortress->getUserProvider())->toBeInstanceOf(BareUserProvider::class);

    expect(fn (): string => $fortress->getUserModelClass())
        ->toThrow(GuardConfigurationException::class, GuardConfigurationException::providerWithoutModel('app', 'bare-with-provider', BareUserProvider::class)->getMessage());
});

test('a user of another type with the same id is not the current user', function () {
    $user = $this->createUser(['name' => 'Ana']);
    $this->actingAs($user);

    expect(Guardian::getDefaultFortress()->isCurrentUser($user))->toBeTrue();
    expect(Guardian::getDefaultFortress()->isCurrentUser((new Admin)->forceFill(['id' => $user->getKey()])))->toBeFalse();
});
