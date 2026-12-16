<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Contracts\AccountEventType;
use Datalogix\Guardian\Contracts\SecurityEventType;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\Enums\PlanAccountEvent;
use ValueError;

test('nothing notifies the users by default', function () {
    expect(Fortress::make()->id('app')->notifiesUsersOf(AccountEvent::PasswordChanged))->toBeFalse();
});

test('a notifier is given the event and the fortress', function () {
    $given = [];
    $fortress = Fortress::make()->id('app')->notifiesUsersWhen('acme', function (AccountEventType $event, Fortress $fortress) use (&$given): bool {
        $given = [$event, $fortress];

        return $event === AccountEvent::PasswordChanged;
    });

    expect($fortress->notifiesUsersOf(AccountEvent::PasswordChanged))->toBeTrue();
    expect($given)->toBe([AccountEvent::PasswordChanged, $fortress]);
    expect($fortress->notifiesUsersOf(AccountEvent::PasswordReset))->toBeFalse();
});

test('an event is found by its value', function () {
    Guardian::registerAccountEvents(PlanAccountEvent::class);
    $fortress = Fortress::make()->id('app')->notifiesUsersWhen('acme', fn (AccountEventType $event): bool => $event === PlanAccountEvent::PlanChanged);

    expect($fortress->notifiesUsersOf('plan_changed'))->toBeTrue();
    expect($fortress->notifiesUsersOf('invoice_issued'))->toBeFalse();
});

test('an unknown value fails', function () {
    expect(fn () => Fortress::make()->id('app')->notifiesUsersOf('plan_changed'))
        ->toThrow(ValueError::class, '"plan_changed" is not a valid account event: register its enum with Guardian::registerAccountEvents().');
});

test('any notifier telling the users is enough', function () {
    $fortress = Fortress::make()->id('app')
        ->notifiesUsersWhen('mail', fn (AccountEventType $event): bool => $event instanceof SecurityEventType && $event->isSecurityEvent())
        ->notifiesUsersWhen('sms', fn (AccountEventType $event): bool => $event === AccountEvent::LockedOut);

    expect($fortress->notifiesUsersOf(AccountEvent::PasswordChanged))->toBeTrue();
    expect($fortress->notifiesUsersOf(AccountEvent::LockedOut))->toBeTrue();
    expect($fortress->notifiesUsersOf(AccountEvent::LoggedIn))->toBeFalse();
});

test('a notifier of the same name is replaced, and can be removed', function () {
    $fortress = Fortress::make()->id('app')
        ->notifiesUsersWhen('acme', fn (): bool => true)
        ->notifiesUsersWhen('acme', fn (AccountEventType $event): bool => $event === AccountEvent::PasswordReset);

    expect($fortress->notifiesUsersOf(AccountEvent::PasswordChanged))->toBeFalse();
    expect($fortress->notifiesUsersOf(AccountEvent::PasswordReset))->toBeTrue();

    $fortress->withoutUserNotification('acme');

    expect($fortress->notifiesUsersOf(AccountEvent::PasswordReset))->toBeFalse();
});
