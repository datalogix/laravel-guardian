<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Support\Facades\Event;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic(), Fortress::make()->admin()]);
});

test('the event carries the fortress recording it', function () {
    Event::fake([AccountEventRecorded::class]);
    $admin = Guardian::getFortress('admin');

    $admin->recordAccountEvent($this->createUser(), AccountEvent::LoggedOut);

    Event::assertDispatchedTimes(AccountEventRecorded::class, 1);
    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event): bool => $event->fortress === $admin);
});
