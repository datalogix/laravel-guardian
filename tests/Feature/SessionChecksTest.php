<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Actions\Logout;
use Datalogix\Guardian\Events\RevokingAccess;
use Datalogix\Guardian\Events\SignedOutEverywhere;
use Datalogix\Guardian\Events\SigningOut;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Fixtures\RefusesBlockedName;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;

class SessionChecksTest extends TestCase
{
    protected function fortresses(): array
    {
        return [
            Fortress::make()->basic()
                ->sessionCheck('name', fn (Model $user, Fortress $fortress) => $user->name !== 'Blocked')
                ->signOutWarning('name', fn (Fortress $fortress) => 'Blocked users stay signed in until they come back.'),
        ];
    }

    protected function notChecked(): array
    {
        return [Fortress::make()->basic()->sessionCheck('name', fn () => false, when: fn () => false)];
    }

    protected function byClass(): array
    {
        return [Fortress::make()->basic()->sessionCheck('name', RefusesBlockedName::class)];
    }

    protected function removed(): array
    {
        return [Fortress::make()->basic()->sessionCheck('name', fn () => false)->withoutSessionCheck('name')];
    }

    public function test_a_session_stays_while_the_check_passes(): void
    {
        $this->actingAs($this->createUser(['name' => 'Ana']));

        $this->get(Guardian::getPasswordConfirmationFeature()->getUrl())->assertOk();
        $this->assertAuthenticated();
    }

    public function test_a_session_the_check_refuses_is_signed_out(): void
    {
        $this->actingAs($this->createUser(['name' => 'Blocked']));

        $this->get(Guardian::getPasswordConfirmationFeature()->getUrl())->assertRedirect(url('/login'));
        $this->assertGuest();
    }

    #[WithFortresses('byClass')]
    public function test_an_invokable_class_is_made_through_the_container(): void
    {
        $this->actingAs($this->createUser(['name' => 'Blocked']));

        $this->get(Guardian::getPasswordConfirmationFeature()->getUrl())->assertRedirect(url('/login'));
        $this->assertGuest();
    }

    #[WithFortresses('notChecked')]
    public function test_a_check_runs_only_when_the_fortress_wants_it(): void
    {
        $this->actingAs($this->createUser());

        $this->assertSame([], Guardian::getSessionChecks());
        $this->get(Guardian::getPasswordConfirmationFeature()->getUrl())->assertOk();
    }

    #[WithFortresses('removed')]
    public function test_a_check_can_be_removed(): void
    {
        $this->assertArrayNotHasKey('name', Guardian::getSessionChecks());
    }

    public function test_the_sign_out_command_tells_the_warnings(): void
    {
        $this->createUser(['email' => 'jane@example.com']);

        $this->artisan('guardian:sign-out', ['users' => ['jane@example.com']])
            ->expectsOutputToContain('Blocked users stay signed in until they come back.')
            ->doesntExpectOutputToContain('Nothing signs the open sessions out')
            ->assertSuccessful();
    }

    public function test_signing_out_everywhere_counts_the_sessions_the_listeners_end(): void
    {
        Event::fake([SignedOutEverywhere::class]);
        Event::listen(RevokingAccess::class, fn (RevokingAccess $event) => $event->addSessions(2));
        Event::listen(RevokingAccess::class, fn (RevokingAccess $event) => $event->addSessions(1));

        $this->assertSame(3, Guardian::signOutEverywhere($this->createUser()));
        Event::assertDispatched(SignedOutEverywhere::class, fn ($event) => $event->sessions === 3);
    }

    public function test_signing_out_tells_the_listeners_first(): void
    {
        $user = $this->createUser();
        $this->actingAs($user);
        $signedIn = null;
        Event::listen(SigningOut::class, function (SigningOut $event) use (&$signedIn) {
            $signedIn = $event->user?->is(Guardian::user());
        });

        app(Logout::class)();

        $this->assertTrue($signedIn);
        $this->assertGuest();
    }
}
