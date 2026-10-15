<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\EventTypes;
use Datalogix\Guardian\Support\PostAuthenticationFlow;
use Datalogix\Guardian\Support\SignIn;
use Datalogix\GuardianPluginKit\Testing\Fixtures\Enums\DuplicatePlanAccountEvent;
use Datalogix\GuardianPluginKit\Testing\Fixtures\Enums\PlanAccountEvent;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Facades\Event;
use InvalidArgumentException;
use ValueError;

class EventTypesTest extends TestCase
{
    public function test_the_core_types_are_registered(): void
    {
        $types = app(EventTypes::class);

        $this->assertSame(AccountEvent::LoginSucceeded, $types->accountEvent('login_succeeded'));
        $this->assertSame(AccountEvent::Logout, $types->accountEventFrom('logout'));
        $this->assertNull($types->accountEvent('plan_changed'));
    }

    public function test_an_event_of_a_plugin_is_recorded(): void
    {
        Event::fake([AccountEventRecorded::class]);
        Guardian::registerAccountEvents(PlanAccountEvent::class);
        $user = $this->createUser();

        Guardian::getDefaultFortress()->recordAccountEvent($user, PlanAccountEvent::PlanChanged, ['plan' => 'pro']);

        Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->event === PlanAccountEvent::PlanChanged
            && $event->details === ['plan' => 'pro']
            && $event->user->is($user));
        $this->assertSame('Plan changed to pro', PlanAccountEvent::PlanChanged->describe(['plan' => 'pro']));
    }

    public function test_events_of_a_plugin_are_found_by_value(): void
    {
        Guardian::registerAccountEvents(PlanAccountEvent::class);

        $this->assertSame(PlanAccountEvent::PaymentFailed, app(EventTypes::class)->accountEventFrom('payment_failed'));
        $this->assertSame(PlanAccountEvent::PlanChanged, app(EventTypes::class)->accountEvent('plan_changed'));
    }

    public function test_an_unknown_value_fails(): void
    {
        $this->expectException(ValueError::class);

        app(EventTypes::class)->accountEventFrom('plan_changed');
    }

    public function test_a_security_event_of_a_plugin_is_recorded_with_the_address_to_mail_to(): void
    {
        Event::fake([AccountEventRecorded::class]);
        Guardian::registerAccountEvents(PlanAccountEvent::class);
        $user = $this->createUser();

        Guardian::getDefaultFortress()->recordAccountEvent($user, PlanAccountEvent::PlanChanged, ['plan' => 'pro'], mailTo: 'billing@example.com');

        Event::assertDispatchedTimes(AccountEventRecorded::class, 1);
        Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->event === PlanAccountEvent::PlanChanged
            && $event->details === ['plan' => 'pro']
            && $event->mailTo === 'billing@example.com'
            && $event->user->is($user));
        $this->assertTrue(PlanAccountEvent::PlanChanged->isSecurityEvent());
        $this->assertSame('Your plan was changed', PlanAccountEvent::PlanChanged->label());
        $this->assertSame(['Your plan is now pro.'], PlanAccountEvent::PlanChanged->lines(['plan' => 'pro']));
        $this->assertSame('https://example.com/plan', PlanAccountEvent::PlanChanged->action([], Guardian::getDefaultFortress())['url']);
        $this->assertTrue(PlanAccountEvent::PlanChanged->isSentByDefault());
        $this->assertFalse(PlanAccountEvent::Invoice->isSentByDefault());
    }

    public function test_a_case_that_is_not_a_security_event_answers_neutrally(): void
    {
        $event = PlanAccountEvent::PaymentFailed;

        $this->assertFalse($event->isSecurityEvent());
        $this->assertSame($event->describe(), $event->label());
        $this->assertSame([], $event->lines());
        $this->assertFalse($event->isSentByDefault());
        $this->assertNull($event->action([], Guardian::getDefaultFortress()));
    }

    public function test_security_events_of_a_plugin_are_found_by_value(): void
    {
        Guardian::registerAccountEvents(PlanAccountEvent::class);

        $this->assertSame(PlanAccountEvent::Invoice, app(EventTypes::class)->accountEventFrom('invoice'));
        $this->assertSame(PlanAccountEvent::Invoice, app(EventTypes::class)->accountEventFrom(PlanAccountEvent::Invoice));
        $this->assertContains(PlanAccountEvent::Invoice, app(EventTypes::class)->accountEvents());
        $this->assertNull(app(EventTypes::class)->accountEvent('nothing_like_it'));
    }

    public function test_registering_an_enum_again_changes_nothing(): void
    {
        Guardian::registerAccountEvents(PlanAccountEvent::class);
        Guardian::registerAccountEvents(PlanAccountEvent::class);

        $this->assertSame(PlanAccountEvent::Invoice, app(EventTypes::class)->accountEventFrom('invoice'));
    }

    public function test_two_enums_cannot_share_a_value(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('already used by');

        Guardian::registerAccountEvents(PlanAccountEvent::class, DuplicatePlanAccountEvent::class);
    }

    public function test_a_plugin_tells_how_its_sign_ins_happened(): void
    {
        Guardian::registerSignInMethod('passkey', fn (array $details) => "Signed in with the passkey {$details['passkey']}");

        $this->assertSame('Signed in with the passkey Laptop', AccountEvent::LoginSucceeded->describe(['method' => 'passkey', 'passkey' => 'Laptop']));
        $this->assertSame('Signed in', AccountEvent::LoginSucceeded->describe(['method' => 'unknown']));
    }

    public function test_the_details_of_a_sign_in_are_recorded_with_it(): void
    {
        Event::fake([AccountEventRecorded::class]);
        $user = $this->createUser();

        app(PostAuthenticationFlow::class)->handle($user, false, 'passkey', details: ['passkey' => 'Laptop']);

        Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->event === AccountEvent::LoginSucceeded
            && $event->details === ['method' => 'passkey', 'passkey' => 'Laptop']);
    }

    public function test_the_fortress_adds_details_to_a_sign_in(): void
    {
        Event::fake([AccountEventRecorded::class]);
        $user = $this->createUser();

        Guardian::getDefaultFortress()
            ->signInDetails('plan', fn (SignIn $signIn) => ['plan' => 'free', 'user' => $signIn->user->getKey()])
            ->signInDetails('device', fn () => ['new_device' => false]);

        app(PostAuthenticationFlow::class)->handle($user, false, 'password');

        Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->event === AccountEvent::LoginSucceeded
            && $event->details === ['method' => 'password', 'plan' => 'free', 'user' => $user->getKey()]);
    }

    public function test_details_given_again_under_the_same_name_take_the_place_of_the_first(): void
    {
        $fortress = Guardian::getDefaultFortress()
            ->signInDetails('plan', fn () => ['plan' => 'free'])
            ->signInDetails('plan', fn () => ['plan' => 'pro']);

        $this->assertCount(1, $fortress->getSignInDetails());
        $this->assertSame(['plan' => 'pro'], $fortress->getSignInDetails()['plan'](new SignIn($this->createUser())));
    }

    public function test_only_enums_of_account_events_are_registered(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('must be an enum implementing');

        Guardian::registerAccountEvents(\stdClass::class);
    }
}
