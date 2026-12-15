<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\Enums\PlanAccountEvent;
use Illuminate\Support\Facades\Event;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()]);
});

test('recording tells the listeners what happened and when', function () {
    $this->freezeTime();
    Event::fake([AccountEventRecorded::class]);
    $user = $this->createUser();

    Guardian::getDefaultFortress()->recordAccountEvent($user, AccountEvent::LoginFailed, ['count' => 2]);

    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event): bool => $event->fortress === Guardian::getDefaultFortress()
        && $event->user->is($user)
        && $event->type === AccountEvent::LoginFailed
        && $event->details === ['count' => 2]
        && $event->occurredAt->eq(now()));
});

test('an event of a plugin is recorded like those of the core', function () {
    Event::fake([AccountEventRecorded::class]);
    $user = $this->createUser();

    Guardian::getDefaultFortress()->recordAccountEvent($user, PlanAccountEvent::PlanChanged, ['plan' => 'pro'], mailTo: 'billing@example.com');

    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event): bool => $event->type === PlanAccountEvent::PlanChanged
        && $event->details === ['plan' => 'pro']
        && $event->mailTo === 'billing@example.com'
        && $event->user->is($user));
});

test('an event can be recorded only to be kept', function () {
    Event::fake([AccountEventRecorded::class]);
    $user = $this->createUser();

    Guardian::recordAccountEvent($user, AccountEvent::PasswordChanged, mailTo: 'old@example.com', notifyUser: false);
    Guardian::recordAccountEvent($user, AccountEvent::PasswordReset);

    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event): bool => $event->type === AccountEvent::PasswordChanged && ! $event->notifyUser && $event->mailTo === 'old@example.com');
    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event): bool => $event->type === AccountEvent::PasswordReset && $event->notifyUser && $event->mailTo === null);
});
