<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\RequestOrigin;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Facades\Event;

class RequestOriginTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()];
    }

    public function test_the_console_has_no_ip_address_or_device(): void
    {
        Event::fake([AccountEventRecorded::class]);
        $this->freezeTime();
        RequestOrigin::markAsConsole($this->app['request']);
        $user = $this->createUser();

        Guardian::recordAccountEvent($user, AccountEvent::PasswordChanged);

        Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->ipAddress === null
            && $event->userAgent === null
            && $event->time->eq(now())
            && $event->details === []);
    }

    public function test_a_request_keeps_them(): void
    {
        $this->assertFalse(RequestOrigin::isConsole());
        $this->assertSame('127.0.0.1', RequestOrigin::ip());
    }
}
