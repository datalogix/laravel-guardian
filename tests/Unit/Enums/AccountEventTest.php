<?php

namespace Datalogix\Guardian\Tests\Unit\Enums;

use Datalogix\Guardian\Enums\AccountEvent;
use PHPUnit\Framework\TestCase;

class AccountEventTest extends TestCase
{
    public function test_the_events_that_happen_often_or_repeat_another_are_not_kept_by_default(): void
    {
        $notKept = array_values(array_filter(AccountEvent::cases(), fn (AccountEvent $event) => ! $event->isKeptByDefault()));

        $this->assertSame([AccountEvent::Logout, AccountEvent::LoginFailures], $notKept);
    }

    public function test_only_a_failed_sign_in_and_the_pause_after_it_are_failures(): void
    {
        $failures = array_values(array_filter(AccountEvent::cases(), fn (AccountEvent $event) => $event->isFailure()));

        $this->assertSame([AccountEvent::LoginFailed, AccountEvent::LockedOut], $failures);
    }
}
