<?php

namespace Datalogix\Guardian\Tests\Feature\Notifications;

use Datalogix\Guardian\Actions\ResetPassword;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianPluginKit\Testing\Fixtures\Enums\RecoveryAddressAccountEvent;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Password;

class SecurityEventsTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()];
    }

    /**
     * @return array<int, AccountEvent>
     */
    protected function securityEvents(): array
    {
        return array_values(array_filter(AccountEvent::cases(), fn (AccountEvent $event) => $event->isSecurityEvent()));
    }

    public function test_resetting_the_password_records_its_security_event_once(): void
    {
        Event::fake([AccountEventRecorded::class]);
        $user = $this->createUser();

        app(ResetPassword::class)([
            'token' => Password::broker()->createToken($user),
            'login' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $this->assertCount(1, Event::dispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->event->isSecurityEvent()));
        Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->user->is($user)
            && $event->event === AccountEvent::PasswordReset);
    }

    public function test_each_security_event_is_dispatched_even_without_an_email(): void
    {
        Event::fake([AccountEventRecorded::class]);
        $user = $this->createUser(['email' => '']);

        Guardian::recordAccountEvent($user, AccountEvent::LoginFailures, ['count' => 3]);

        Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->user->is($user)
            && $event->event === AccountEvent::LoginFailures
            && $event->details === ['count' => 3]
            && $event->mailTo === null
            && $event->fortress === Guardian::getCurrentOrDefaultFortress());
    }

    public function test_the_event_carries_the_address_to_mail_to(): void
    {
        Event::fake([AccountEventRecorded::class]);

        Guardian::recordAccountEvent($this->createUser(), AccountEvent::PasswordChanged, mailTo: 'old@example.com');

        Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->mailTo === 'old@example.com');
    }

    public function test_the_event_says_when_where_and_from_which_device_apart_from_its_details(): void
    {
        Event::fake([AccountEventRecorded::class]);
        Carbon::setTestNow('2026-10-06 14:30:00');
        $this->app['request']->server->set('REMOTE_ADDR', '203.0.113.7');
        $this->app['request']->headers->set('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Safari/537.36');

        Guardian::recordAccountEvent($this->createUser(), AccountEvent::LoginFailures, ['count' => 3]);

        Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->details === ['count' => 3]
            && $event->time->eq(now())
            && $event->ipAddress === '203.0.113.7'
            && str_contains($event->userAgent, 'Chrome/140.0'));
    }

    public function test_the_core_security_events(): void
    {
        $this->assertSame(
            [AccountEvent::PasswordChanged, AccountEvent::PasswordReset, AccountEvent::SignedOutEverywhere, AccountEvent::LoginFailures],
            $this->securityEvents(),
        );
    }

    public function test_security_events_are_on_by_default_but_the_application_ones(): void
    {
        $off = [AccountEvent::SignedOutEverywhere];

        foreach ($this->securityEvents() as $event) {
            $this->assertSame(! in_array($event, $off, true), $event->isSentByDefault(), $event->value);
        }
    }

    public function test_every_security_event_has_a_label_and_lines_told_by_its_description(): void
    {
        foreach ($this->securityEvents() as $event) {
            $this->assertNotEmpty($event->label(), $event->value);
            $this->assertNotEmpty($event->lines(['count' => 2]), $event->value);
            $this->assertSame($event->label(), $event->describe(), $event->value);
        }
    }

    public function test_the_other_core_events_answer_neutrally(): void
    {
        $others = array_filter(AccountEvent::cases(), fn (AccountEvent $event) => ! $event->isSecurityEvent());

        $this->assertNotEmpty($others);

        foreach ($others as $event) {
            $this->assertSame($event->describe(), $event->label(), $event->value);
            $this->assertSame([], $event->lines(), $event->value);
            $this->assertFalse($event->isSentByDefault(), $event->value);
        }
    }

    public function test_the_core_events_have_no_action_of_their_own(): void
    {
        foreach (AccountEvent::cases() as $event) {
            $this->assertNull($event->action([], Guardian::getCurrentOrDefaultFortress()), $event->value);
        }
    }

    public function test_only_signing_out_everywhere_is_caused_by_the_application(): void
    {
        foreach ($this->securityEvents() as $event) {
            $this->assertSame($event === AccountEvent::SignedOutEverywhere, $event->isCausedByTheApplication(), $event->value);
            $this->assertTrue($event->isUndoneByResettingThePassword(), $event->value);
        }
    }

    public function test_a_security_event_may_not_be_undone_by_resetting_the_password(): void
    {
        $this->assertFalse(RecoveryAddressAccountEvent::RecoveryAddressChanged->isUndoneByResettingThePassword());
    }

    public function test_the_lines_of_a_security_event_take_its_details(): void
    {
        $this->assertContains(
            __('Someone entered a wrong password for your account :count times within an hour, so signing in with a password was paused for a while.', ['count' => 4]),
            AccountEvent::LoginFailures->lines(['count' => 4]),
        );
        $this->assertContains('Ended by support.', AccountEvent::SignedOutEverywhere->lines(['notes' => ['Ended by support.']]));
    }
}
