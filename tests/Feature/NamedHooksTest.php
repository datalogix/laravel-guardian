<?php

namespace Datalogix\Guardian\Tests\Feature;

use Closure;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Support\Routing\FortressRouteRegistrar;
use Datalogix\Guardian\Testing\Fixtures\User;
use RuntimeException;

test('page props of the same name are replaced and can be removed', function () {
    $fortress = Fortress::make()->id('app')
        ->pageProps('login', 'acme', fn (): array => ['a' => 1])
        ->pageProps('login', 'acme', fn (): array => ['b' => 2])
        ->pageProps('*', 'every', fn (): array => ['c' => 3]);

    expect($fortress->getPageProps('login'))->toBe(['c' => 3, 'b' => 2]);

    $fortress->withoutPageProps('login', 'acme')->withoutPageProps('*', 'every');

    expect($fortress->getPageProps('login'))->toBe([]);
});

test('a slot of every page reaches a page with a dot in its name', function () {
    $fortress = Fortress::make()->id('app')->slot('*.after', 'acme', livewire: 'every-after');

    expect($fortress->getLivewireSlots('two-factor.setup.after'))->toBe(['every-after']);
});

test('slots of the same name in two places are both kept', function () {
    $fortress = Fortress::make()->id('app')
        ->slot('*.top', 'acme', livewire: 'every-top', inertia: 'EveryTop')
        ->slot('login.top', 'acme', livewire: 'login-top', inertia: 'LoginTop');

    expect($fortress->getLivewireSlots('login.top'))->toBe(['every-top', 'login-top']);
    expect($fortress->getInertiaSlots('login'))->toBe(['login.top' => ['EveryTop', 'LoginTop']]);

    $fortress->withoutSlot('login.top', 'acme');

    expect($fortress->getLivewireSlots('login.top'))->toBe(['every-top']);
});

test('the callbacks can be removed by name', function () {
    $noop = fn (): null => null;

    $fortress = Fortress::make()->id('app')
        ->beforeLogin('acme', $noop)
        ->afterLogin('acme', $noop)
        ->routes('acme', $noop)
        ->authenticatedRoutes('acme', fn (): never => throw new RuntimeException('A removed route was registered.'))
        ->withoutBeforeLogin('acme')
        ->withoutAfterLogin('acme')
        ->withoutRoutes('acme')
        ->withoutAuthenticatedRoutes('acme');

    expect($fortress->getLoginSettings()->beforeLogin)->toBe([]);
    expect($fortress->getLoginSettings()->afterLogin)->toBe([]);
    expect($fortress->getRoutes())->toBe([]);
    (new FortressRouteRegistrar($fortress))->register();
});

test('the password hooks can be replaced and removed by name', function () {
    $verified = [];
    $user = new User;

    $fortress = Fortress::make()->id('app')
        ->newPasswordRules('acme', fn (): array => ['min:8'])
        ->newPasswordRules('acme', fn (): array => ['min:12'])
        ->savingPassword('acme', fn (): array => ['changed' => true])
        ->passwordVerified('acme', function () use (&$verified): void {
            $verified[] = 'acme';
        });

    expect($fortress->getNewPasswordRules())->toBe(['min:12']);
    expect($fortress->collectSavingPasswordAttributes($user, 'secret', 'change'))->toBe(['changed' => true]);

    $fortress->withoutNewPasswordRules('acme')->withoutSavingPassword('acme')->withoutPasswordVerified('acme');

    expect($fortress->getLoginSettings()->passwordVerified)->toBe([]);

    expect($fortress->getNewPasswordRules())->toBe([]);
    expect($fortress->collectSavingPasswordAttributes($user, 'secret', 'change'))->toBe([]);
    expect($verified)->toBe([]);
});

test('what plugins add by name can be removed', function (Closure $addAndRemove, Closure $isGone) {
    expect($isGone($addAndRemove(Fortress::make()->id('app'))))->toBeTrue();
})->with([
    'login details' => [
        fn (Fortress $fortress): Fortress => $fortress->loginDetails('acme', fn (): array => ['device' => 'new'])->withoutLoginDetails('acme'),
        fn (Fortress $fortress): bool => $fortress->getLoginDetails() === [],
    ],
    'login context' => [
        fn (Fortress $fortress): Fortress => $fortress->loginContext('acme', fn (): array => ['device' => 'new'])->withoutLoginContext('acme'),
        fn (Fortress $fortress): bool => $fortress->getLoginContext() === [],
    ],
    'logout warning' => [
        fn (Fortress $fortress): Fortress => $fortress->logoutWarning('acme', fn (): string => 'Sessions of acme last.')->withoutLogoutWarning('acme'),
        fn (Fortress $fortress): bool => ! in_array('Sessions of acme last.', $fortress->getLogoutWarnings(), true),
    ],
    'fallback login URL' => [
        fn (Fortress $fortress): Fortress => $fortress->fallbackLoginUrl('acme', fn (): string => '/magic-link')->withoutFallbackLoginUrl('acme'),
        fn (Fortress $fortress): bool => $fortress->getLoginUrl() === null,
    ],
    'migration' => [
        fn (Fortress $fortress): Fortress => $fortress->migration('acme.php')->withoutMigration('acme.php'),
        fn (Fortress $fortress): bool => $fortress->getMigrations() === [],
    ],
    'creates users' => [
        fn (Fortress $fortress): Fortress => $fortress->createsUsersWhen('acme', fn (): bool => true)->withoutUserCreation('acme'),
        fn (Fortress $fortress): bool => ! $fortress->createsUsers(),
    ],
    'sends e-mails' => [
        fn (Fortress $fortress): Fortress => $fortress->sendsEmailsWhen('acme', fn (): bool => true)->withoutEmailSending('acme'),
        fn (Fortress $fortress): bool => ! $fortress->sendsEmails(),
    ],
]);

test('the conditions of the core can be removed too', function () {
    $fortress = Fortress::make()->id('app')->basic()->registration()
        ->withoutUserCreation('registration')
        ->withoutEmailSending('registration')
        ->withoutEmailSending('password-reset');

    expect($fortress->createsUsers())->toBeFalse();
    expect($fortress->sendsEmails())->toBeFalse();
});
