<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire;

use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\FrameworkResolver;
use Datalogix\Guardian\Framework\Livewire\LivewireAdapter;
use Datalogix\Guardian\Framework\Livewire\Pages\Login;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Fixtures\Pages\AcmeLogin;
use Livewire\Livewire;

pest()->group('livewire');

test('the pages take the page names of an adapter registered in place of the bundled one', function () {
    app(FrameworkResolver::class)->register(new class extends LivewireAdapter {});
    Guardian::registerPages(Framework::Livewire, ['login' => AcmeLogin::class]);

    Livewire::test(AcmeLogin::class)->assertOk()->assertViewIs('guardian::login');
});

test('the pages take the views of an adapter registered in place of the bundled one', function () {
    app(FrameworkResolver::class)->register(new class extends LivewireAdapter
    {
        public function viewFor(string $page, Fortress $fortress): string
        {
            return 'guardian::forgot-password';
        }
    });

    Livewire::test(Login::class)->assertViewIs('guardian::forgot-password');
});
