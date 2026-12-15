<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Livewire\LivewireAdapter;
use Datalogix\Guardian\Guardian;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

defineEnvironment(function ($app) {
    $app['view']->addNamespace('guardian-tests', dirname(__DIR__, 3).'/Fixtures/views');

    $this->withFortresses(fn (): array => [
        Fortress::make()->livewire()->product()->default(),
        Fortress::make()->livewire(views: 'guardian-tests::admin-auth')->product('admin')->path('admin'),
    ]);
});

function livewireAdapter(): LivewireAdapter
{
    return app(LivewireAdapter::class);
}

test('a page uses the view of its fortress when it exists', function () {
    $this->get('/admin/login')->assertOk()->assertSee('ADMIN LOGIN VIEW');
    $this->get('/login')->assertOk()->assertDontSee('ADMIN LOGIN VIEW');
});

test('a page the folder does not have falls back to the guardian view', function () {
    $admin = Guardian::getFortress('admin');

    expect(livewireAdapter()->viewFor('login', $admin))->toBe('guardian-tests::admin-auth.login');
    expect(livewireAdapter()->viewFor('register', $admin))->toBe('guardian::register');

    $this->get('/admin/register')->assertOk()->assertDontSee('ADMIN LOGIN VIEW')->assertSee('guardian test page: register');
});

test('a fortress without views uses the bundled ones', function () {
    expect(livewireAdapter()->viewFor('login', Guardian::getDefaultFortress()))->toBe('guardian::login');
});

test('a trailing dot in the folder is tolerated', function () {
    $fortress = Fortress::make()->livewire(views: 'guardian-tests::admin-auth.');

    expect(livewireAdapter()->viewFor('login', $fortress))->toBe('guardian-tests::admin-auth.login');
});
