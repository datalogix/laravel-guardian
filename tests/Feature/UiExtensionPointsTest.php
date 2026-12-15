<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\FrameworkResolver;
use Datalogix\Guardian\Framework\Livewire\Pages\Login;
use Datalogix\Guardian\Framework\Livewire\Pages\Register;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Fixtures\Pages\AcmeLogin;
use Datalogix\Guardian\Tests\Fixtures\Pages\UntypedLogin;
use Livewire\Livewire;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['view']->addNamespace('guardian-tests', dirname(__DIR__).'/Fixtures/views');

    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()
            ->slot('login.before', 'terms', livewire: 'guardian-tests::slots.terms')
            ->slot('login.after', 'help', livewire: fn (): string => '<p>slot closure: help</p>'),
    ]);
});

test('slots are rendered around the page', function () {
    $this->get('/login')->assertOk()->assertSeeInOrder([
        'slot view: terms',
        'guardian test page: login',
        'slot closure: help',
    ], escape: false);
})->group('livewire');

test('the top slot comes first', function () {
    Guardian::getDefaultFortress()->slot('*.top', 'top', livewire: fn (string $page): string => "<p>slot top: {$page}</p>");

    $this->get('/login')->assertOk()->assertSeeInOrder([
        'slot top: login',
        'slot view: terms',
        'guardian test page: login',
    ], escape: false);
})->group('livewire');

test('the slots of one page stay off the others', function () {
    $this->get('/forgot-password')->assertOk()->assertDontSee('slot ');
})->group('livewire');

test('page props reach the livewire view', function () {
    Guardian::getDefaultFortress()->pageProps('confirm-password', 'acme', fn (): array => [
        'note' => 'https://acme.test/confirm',
    ]);
    $this->actingAs($this->createUser());

    $this->get(Guardian::getConfirmPasswordFeature()->getUrl())->assertOk()->assertSee('https://acme.test/confirm');
})->group('livewire');

test('page props win over the data of the page', function () {
    Guardian::getDefaultFortress()->pageProps('register', 'acme', fn (): array => ['asksEmail' => 'overridden']);

    Livewire::test(Register::class)->assertViewHas('asksEmail', 'overridden');
})->group('livewire');

test('page props get the fortress and merge in order', function () {
    $fortress = Fortress::make()->id('app')
        ->pageProps('ping', 'first', fn (string $page, Fortress $fortress): array => ['fortress' => $fortress->getId(), 'a' => 1])
        ->pageProps('ping', 'second', fn (): array => ['a' => 2, 'b' => 3]);

    expect($fortress->getPageProps('ping'))->toBe(['fortress' => 'app', 'a' => 2, 'b' => 3]);
    expect($fortress->getPageProps('nothing'))->toBe([]);
});

test('page props of every page come first and get the page', function () {
    $fortress = Fortress::make()
        ->pageProps('ping', 'own', fn (): array => ['a' => 2])
        ->pageProps('*', 'every', fn (string $page): array => ['page' => $page, 'a' => 1]);

    expect($fortress->getPageProps('ping'))->toBe(['page' => 'ping', 'a' => 2]);
    expect($fortress->getPageProps('login'))->toBe(['page' => 'login', 'a' => 1]);
});

test('a slot of every page goes with those of each page', function () {
    $fortress = Fortress::make()
        ->slot('login.top', 'own', livewire: 'login-top', inertia: 'LoginTop')
        ->slot('*.top', 'every', livewire: fn (string $page): string => "<p>{$page}</p>", inertia: 'EveryTop');

    expect($fortress->getInertiaSlots('login'))->toBe(['login.top' => ['EveryTop', 'LoginTop']]);
    expect($fortress->getInertiaSlots('register'))->toBe(['register.top' => ['EveryTop']]);
    expect($fortress->getLivewireSlots('login.top'))->toHaveCount(2);
    expect($fortress->getLivewireSlots('register.top')[0]('register'))->toBe('<p>register</p>');
});

test('the core adds no page props of its own', function () {
    expect(Guardian::getDefaultFortress()->getPageProps('login'))->toBe([]);
});

test('pages registered for a front-end replace or add to the bundled ones', function () {
    $page = new class extends Login {};

    Guardian::registerPages(Framework::Livewire, ['login' => $page::class, 'ping' => $page::class]);

    $adapter = app(FrameworkResolver::class)->adapter(Framework::Livewire);
    expect($adapter->pageAction('login'))->toBe($page::class);
    expect($adapter->pageAction('ping'))->toBe($page::class);
})->group('livewire');

test('a page registered in place of a bundled one renders as that page', function () {
    Guardian::registerPages(Framework::Livewire, ['login' => AcmeLogin::class]);

    Livewire::test(AcmeLogin::class)->assertOk()->assertViewIs('guardian::login');
})->group('livewire');

test('a bundled page may be extended without return types', function () {
    Guardian::registerPages(Framework::Livewire, ['login' => UntypedLogin::class]);

    Livewire::test(UntypedLogin::class)->assertOk()->assertSet('remember', true);
})->group('livewire');

test('a page given as the route action renders as the page of its feature', function () {
    Guardian::getDefaultFortress()->login(routeAction: AcmeLogin::class);

    Livewire::test(AcmeLogin::class)->assertOk()->assertViewIs('guardian::login');
})->group('livewire');

test('a slot only for livewire gives inertia nothing', function () {
    $fortress = Fortress::make()->slot('login.top', 'own', livewire: 'login-top');

    expect($fortress->getInertiaSlots('login'))->toBe([]);
    expect($fortress->getLivewireSlots('login.top'))->toBe(['login-top']);
});

test('a slot only for inertia gives livewire nothing', function () {
    $fortress = Fortress::make()->slot('login.top', 'own', inertia: 'LoginTop');

    expect($fortress->getLivewireSlots('login.top'))->toBe([]);
    expect($fortress->getInertiaSlots('login'))->toBe(['login.top' => ['LoginTop']]);
});

test('the inertia slots of a page leave those of a page starting with its key', function () {
    $fortress = Fortress::make()->slot('login-code.top', 'own', inertia: 'LoginCodeTop');

    expect($fortress->getInertiaSlots('login'))->toBe([]);
    expect($fortress->getInertiaSlots('login-code'))->toBe(['login-code.top' => ['LoginCodeTop']]);
});
