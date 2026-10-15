<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Inertia\InertiaAdapter;
use PHPUnit\Framework\Attributes\Group;

#[Group('inertia')]
class InertiaExtensionPointsTest extends InertiaTestCase
{
    protected function fortresses(): array
    {
        return [
            Fortress::make()->inertia()->product()->default()
                ->slot('login.after', inertia: 'AcmeButtons')
                ->slot('login.after', livewire: 'only-for-livewire')
                ->slot('sign-up.before', inertia: 'Terms')
                ->pageProps('login', fn () => ['acme' => true, 'helpUrl' => 'https://acme.test/help']),
        ];
    }

    public function test_the_page_gets_its_name_and_its_slots(): void
    {
        $this->assertPage($this->inertiaGet('/login'), 'Guardian/Login', [
            'guardianPage' => 'login',
            'slots' => ['login.after' => ['AcmeButtons']],
        ]);
    }

    public function test_page_props_are_added_and_win_over_those_of_the_page(): void
    {
        $this->assertPage($this->inertiaGet('/login'), 'Guardian/Login', [
            'acme' => true,
            'helpUrl' => 'https://acme.test/help',
        ]);
    }

    public function test_a_plugin_names_the_component_of_its_page(): void
    {
        InertiaAdapter::nameComponents(['sso-choice' => 'SSOChoice']);

        $this->assertSame('Guardian/SSOChoice', InertiaAdapter::component('sso-choice'));
        $this->assertSame('Acme/SSOChoice', InertiaAdapter::component('sso-choice', Fortress::make()->inertia(prefix: 'Acme')));
        $this->assertSame('Guardian/PlanChoice', InertiaAdapter::component('plan-choice'));
    }
}
