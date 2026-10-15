<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\FrameworkResolver;
use Datalogix\Guardian\Framework\Livewire\Pages\Login;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Fixtures\Plugins\PingPlugin;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use Datalogix\GuardianPluginKit\Testing\TestCase;

class UiExtensionPointsTest extends TestCase
{
    protected function fortresses(): array
    {
        return [
            Fortress::make()->basic()
                ->slot('login.before', livewire: 'guardian-tests::slots.terms')
                ->slot('login.after', livewire: fn () => '<p>slot closure: help</p>'),
        ];
    }

    protected function withSignedInPages(): array
    {
        return [
            Fortress::make()->product()->default()->passwordUpdate()
                ->plugin(PingPlugin::make())
                ->signedInPage('ping', 'Ping', order: 5)
                ->signedInPage('missing', 'Missing'),
        ];
    }

    public function test_slots_are_rendered_around_the_page(): void
    {
        $this->get('/login')->assertOk()->assertSeeInOrder([
            'slot view: terms',
            'guardian test page: login',
            'slot closure: help',
        ], escape: false);
    }

    public function test_the_top_slot_comes_first(): void
    {
        Guardian::getDefaultFortress()->slot('*.top', livewire: fn (string $page) => "<p>slot top: {$page}</p>");

        $this->get('/login')->assertOk()->assertSeeInOrder([
            'slot top: login',
            'slot view: terms',
            'guardian test page: login',
        ], escape: false);
    }

    public function test_a_page_without_slots_renders_as_before(): void
    {
        $this->get('/forgot-password')->assertOk()->assertDontSee('slot ');
    }

    public function test_page_props_reach_the_livewire_view_and_win_over_its_own_data(): void
    {
        Guardian::getDefaultFortress()->pageProps('confirm-password', fn () => [
            'note' => 'https://acme.test/confirm',
        ]);
        $this->actingAs($this->createUser());

        $this->get(Guardian::getPasswordConfirmationFeature()->getUrl())->assertOk()->assertSee('https://acme.test/confirm');
    }

    public function test_page_props_get_the_fortress_and_merge_in_order(): void
    {
        $fortress = Fortress::make()->id('app')
            ->pageProps('ping', fn (Fortress $fortress) => ['fortress' => $fortress->getId(), 'a' => 1])
            ->pageProps('ping', fn () => ['a' => 2, 'b' => 3]);

        $this->assertSame(['fortress' => 'app', 'a' => 2, 'b' => 3], $fortress->getPageProps('ping'));
        $this->assertSame([], $fortress->getPageProps('nothing'));
    }

    public function test_page_props_of_every_page_come_first_and_get_the_page(): void
    {
        $fortress = Fortress::make()
            ->pageProps('ping', fn () => ['a' => 2])
            ->pageProps('*', fn (Fortress $fortress, string $page) => ['page' => $page, 'a' => 1]);

        $this->assertSame(['page' => 'ping', 'a' => 2], $fortress->getPageProps('ping'));
        $this->assertSame(['page' => 'login', 'a' => 1], $fortress->getPageProps('login'));
    }

    public function test_a_slot_of_every_page_goes_with_those_of_each_page(): void
    {
        $fortress = Fortress::make()
            ->slot('login.top', livewire: 'login-top', inertia: 'LoginTop')
            ->slot('*.top', livewire: fn (string $page) => "<p>{$page}</p>", inertia: 'EveryTop');

        $this->assertSame(['login.top' => ['EveryTop', 'LoginTop']], $fortress->getInertiaSlots('login'));
        $this->assertSame(['sign-up.top' => ['EveryTop']], $fortress->getInertiaSlots('sign-up'));
        $this->assertCount(2, $fortress->getLivewireSlot('login.top'));
        $this->assertSame('<p>sign-up</p>', $fortress->getLivewireSlot('sign-up.top')[0]('sign-up'));
    }

    public function test_the_core_adds_no_page_props_of_its_own(): void
    {
        $this->assertSame([], Guardian::getDefaultFortress()->getPageProps('login'));
    }

    #[WithFortresses('withSignedInPages')]
    public function test_signed_in_pages_follow_their_order_and_the_features_that_are_on(): void
    {
        $fortress = Guardian::getDefaultFortress();

        $this->assertSame(
            ['ping', 'update-password'],
            array_column($fortress->getSignedInPages(), 'page'),
        );
        $this->assertTrue($fortress->isSignedInPage('ping'));
        // Listed in the menu, a page still gets the signed-in layout only when its feature says so.
        $this->assertFalse($fortress->usesSignedInLayout('ping'));
        $this->assertTrue($fortress->usesSignedInLayout('update-password'));
    }

    #[WithFortresses('withSignedInPages')]
    public function test_a_signed_in_page_is_removed(): void
    {
        $fortress = Guardian::getDefaultFortress()->withoutSignedInPage('update-password');

        $this->assertSame(['ping'], array_column($fortress->getSignedInPages(), 'page'));
        $this->assertFalse($fortress->isSignedInPage('update-password'));
        $this->assertTrue($fortress->usesSignedInLayout('update-password'));
    }

    public function test_a_page_registered_for_a_front_end_wins_over_the_bundled_one(): void
    {
        $page = new class extends Login {};

        Guardian::registerPages(Framework::Livewire, ['login' => $page::class, 'ping' => $page::class]);

        $adapter = app(FrameworkResolver::class)->adapter(Framework::Livewire);
        $this->assertSame($page::class, $adapter->pageAction('login'));
        $this->assertSame($page::class, $adapter->pageAction('ping'));
    }

    public function test_a_slot_only_for_livewire_gives_inertia_nothing(): void
    {
        $fortress = Fortress::make()->slot('login.top', livewire: 'login-top');

        $this->assertSame([], $fortress->getInertiaSlots('login'));
        $this->assertSame(['login-top'], $fortress->getLivewireSlot('login.top'));
    }
}
