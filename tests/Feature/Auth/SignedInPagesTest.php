<?php

namespace Datalogix\Guardian\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Fixtures\Plugins\PingPlugin;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use Datalogix\GuardianPluginKit\Testing\TestCase;

class SignedInPagesTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->passwordUpdate()
            ->plugin(PingPlugin::make())->signedInPage('ping', 'Ping', order: 5, danger: true)];
    }

    protected function withSignedInLayout(): array
    {
        return [Fortress::make()->basic()->passwordUpdate()->signedInLayout('guardian-tests::app.signed-in')];
    }

    protected function withoutSignedInPages(): array
    {
        return [Fortress::make()->basic()];
    }

    public function test_the_pages_are_those_the_fortress_has_in_order(): void
    {
        $links = Guardian::getSignedInPages();

        $this->assertSame(['ping', 'update-password'], array_column($links, 'page'));
        $this->assertSame(url('/account/password'), $links[1]['url']);
        $this->assertSame([true, false], array_column($links, 'danger'));
    }

    public function test_the_labels_are_translated(): void
    {
        app()->setLocale('pt_BR');

        $this->assertSame('Alterar senha', Guardian::getSignedInPages()[1]['label']);
    }

    #[WithFortresses('withoutSignedInPages')]
    public function test_a_fortress_without_signed_in_pages_lists_none(): void
    {
        $this->assertSame([], Guardian::getSignedInPages());
    }

    public function test_the_core_adds_nothing_above_a_signed_in_page(): void
    {
        $this->actingAs($this->createUser());

        $this->get('/account/password')->assertOk()->assertSee('guardian test layout: simple  ', false);
    }

    #[WithFortresses('withSignedInLayout')]
    public function test_the_signed_in_pages_use_the_signed_in_layout(): void
    {
        $this->actingAs($this->createUser());

        $this->get('/account/password')->assertOk()->assertSee('app signed-in layout');
        $this->get('/login')->assertRedirect();
    }
}
