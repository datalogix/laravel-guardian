<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Facades\Event;

class AccountEventRecordedTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()];
    }

    public function test_recording_tells_the_listeners_what_happened_and_when(): void
    {
        Event::fake([AccountEventRecorded::class]);
        $user = $this->createUser();

        Guardian::getDefaultFortress()->recordAccountEvent($user, AccountEvent::LoginFailed, ['count' => 2]);

        Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->fortress === Guardian::getDefaultFortress()
            && $event->user->is($user)
            && $event->event === AccountEvent::LoginFailed
            && $event->details === ['count' => 2]
            && $event->time->isToday());
    }

    public function test_it_is_dispatched_whatever_the_fortress(): void
    {
        Event::fake([AccountEventRecorded::class]);

        Guardian::getDefaultFortress()->recordAccountEvent($this->createUser(), AccountEvent::Logout);

        Event::assertDispatchedTimes(AccountEventRecorded::class, 1);
    }

    public function test_an_event_can_be_recorded_only_to_be_kept(): void
    {
        Event::fake([AccountEventRecorded::class]);
        $user = $this->createUser();

        Guardian::recordAccountEvent($user, AccountEvent::PasswordChanged, mailTo: 'old@example.com', tellUser: false);
        Guardian::recordAccountEvent($user, AccountEvent::PasswordReset);

        Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->event === AccountEvent::PasswordChanged && ! $event->tellUser && $event->mailTo === 'old@example.com');
        Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->event === AccountEvent::PasswordReset && $event->tellUser && $event->mailTo === null);
    }
}
