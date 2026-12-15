<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Contracts\AccountEventType;
use Datalogix\Guardian\Contracts\SecurityEventType;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Exceptions\EnumRegistrationConfigurationException;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Registries\EventTypes;
use Datalogix\Guardian\Testing\Fixtures\Enums\PlanAccountEvent;
use Datalogix\Guardian\Tests\Fixtures\Enums\DuplicatePlanAccountEvent;
use Datalogix\Guardian\Tests\Fixtures\Enums\IntBackedAccountEvent;
use ValueError;

test('the core types are registered', function () {
    $types = app(EventTypes::class);

    expect($types->getAccountEvent('logged_in'))->toBe(AccountEvent::LoggedIn);
    expect($types->accountEventFrom('logged_out'))->toBe(AccountEvent::LoggedOut);
    expect($types->getAccountEvent('plan_changed'))->toBeNull();
});

test('the events of a registered enum are found by value', function () {
    Guardian::registerAccountEvents(PlanAccountEvent::class);
    $types = app(EventTypes::class);

    expect($types->accountEventFrom('payment_failed'))->toBe(PlanAccountEvent::PaymentFailed);
    expect($types->getAccountEvent('plan_changed'))->toBe(PlanAccountEvent::PlanChanged);
    expect($types->accountEventFrom(PlanAccountEvent::InvoiceIssued))->toBe(PlanAccountEvent::InvoiceIssued);
    expect($types->accountEvents())->toBe([...AccountEvent::cases(), ...PlanAccountEvent::cases()]);
    expect($types->getAccountEvent('nothing_like_it'))->toBeNull();
});

test('an unknown value fails', function () {
    expect(fn () => app(EventTypes::class)->accountEventFrom('plan_changed'))
        ->toThrow(ValueError::class, '"plan_changed" is not a valid account event: register its enum with Guardian::registerAccountEvents().');
});

test('registering an enum again changes nothing', function () {
    Guardian::registerAccountEvents(PlanAccountEvent::class);
    Guardian::registerAccountEvents(PlanAccountEvent::class);

    expect(app(EventTypes::class)->accountEventFrom('invoice_issued'))->toBe(PlanAccountEvent::InvoiceIssued);
});

test('two enums cannot share a value', function () {
    expect(fn () => Guardian::registerAccountEvents(PlanAccountEvent::class, DuplicatePlanAccountEvent::class))
        ->toThrow(EnumRegistrationConfigurationException::class, EnumRegistrationConfigurationException::valueInUse('plan_changed', DuplicatePlanAccountEvent::class, PlanAccountEvent::class)->getMessage());
});

test('a plugin tells how its logins happened', function () {
    Guardian::registerLoginMethod('passkey', fn (array $details): string => "Logged in with the passkey {$details['passkey']}");

    expect(AccountEvent::LoggedIn->describe(['method' => 'passkey', 'passkey' => 'Laptop']))->toBe('Logged in with the passkey Laptop');
    expect(AccountEvent::LoggedIn->describe(['method' => 'unknown']))->toBe('Logged in');
});

test('a method that is not a string is an unknown one', function () {
    expect(AccountEvent::LoggedIn->describe(['method' => ['passkey']]))->toBe('Logged in');
    expect(AccountEvent::LoginFailed->describe(['method' => ['passkey']]))->toBe('Failed login');
    expect(AccountEvent::LoginFailed->describe(['method' => 1]))->toBe('Failed login');
});

test('the label of an account event does not go through its description', function () {
    Guardian::registerLoginMethod('password', fn (): string => 'Logged in with a password');

    expect(AccountEvent::LoggedIn->describe())->toBe('Logged in with a password');
    expect(AccountEvent::LoggedIn->label())->toBe('Logged in');

    foreach (AccountEvent::cases() as $event) {
        expect($event->label())->not->toBe('');
    }
});

test('only enums of account events are registered', function () {
    expect(fn () => Guardian::registerAccountEvents(\stdClass::class))
        ->toThrow(EnumRegistrationConfigurationException::class, EnumRegistrationConfigurationException::notAnEnumOf(\stdClass::class, AccountEventType::class)->getMessage());
});

test('an interface of account events is refused', function () {
    expect(fn () => Guardian::registerAccountEvents(SecurityEventType::class))
        ->toThrow(EnumRegistrationConfigurationException::class, EnumRegistrationConfigurationException::notAnEnumOf(SecurityEventType::class, AccountEventType::class)->getMessage());
});

test('an enum of account events not backed by strings is refused', function () {
    expect(fn () => Guardian::registerAccountEvents(IntBackedAccountEvent::class))
        ->toThrow(EnumRegistrationConfigurationException::class, EnumRegistrationConfigurationException::notStringBacked(IntBackedAccountEvent::class)->getMessage());
});

test('a failed login is told by its method', function () {
    Guardian::registerLoginMethod('passkey', fn (): string => 'Logged in with a passkey', fn (): string => 'Failed login: wrong passkey');

    expect(AccountEvent::LoginFailed->describe())->toBe('Failed login: wrong password');
    expect(AccountEvent::LoginFailed->describe(['method' => 'passkey']))->toBe('Failed login: wrong passkey');
    expect(AccountEvent::LoginFailed->describe(['method' => 'unknown']))->toBe('Failed login');
});

test('registering a method again without telling its failures forgets the old ones', function () {
    Guardian::registerLoginMethod('passkey', fn (): string => 'Logged in with a passkey', fn (): string => 'Failed login: wrong passkey');
    Guardian::registerLoginMethod('passkey', fn (): string => 'Logged in with a security key');

    expect(AccountEvent::LoggedIn->describe(['method' => 'passkey']))->toBe('Logged in with a security key');
    expect(AccountEvent::LoginFailed->describe(['method' => 'passkey']))->toBe('Failed login');
});
