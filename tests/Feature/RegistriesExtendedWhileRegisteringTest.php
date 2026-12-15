<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Registries\EventTypes;
use Datalogix\Guardian\Support\Registries\Identifiers;
use Datalogix\Guardian\Testing\Fixtures\Enums\CpfIdentifier;
use Datalogix\Guardian\Testing\Fixtures\Enums\PlanAccountEvent;

use function Orchestra\Testbench\Pest\defineEnvironment;

// Like the `register()` of a service provider: before the application boots and the registries are made.
defineEnvironment(function ($app) {
    expect($app->resolved(EventTypes::class))->toBeFalse()
        ->and($app->resolved(Identifiers::class))->toBeFalse();

    Guardian::registerAccountEvents(PlanAccountEvent::class);
    Guardian::registerLoginMethod('passkey', fn (): string => 'Logged in with a passkey');
    Guardian::registerIdentifiers(CpfIdentifier::class);

    expect($app->resolved('guardian'))->toBeFalse();

    $this->withFortresses(fn (): array => [Fortress::make()->basic()->identifierType('cpf')]);
});

test('what is registered before the registries are made is in them', function () {
    expect(app(EventTypes::class)->accountEventFrom('plan_changed'))->toBe(PlanAccountEvent::PlanChanged)
        ->and(AccountEvent::LoggedIn->describe(['method' => 'passkey']))->toBe('Logged in with a passkey')
        ->and(Guardian::getIdentifierType())->toBe(CpfIdentifier::Cpf);
});

test('a registry made again has it again', function () {
    $this->app->forgetInstance(EventTypes::class);
    $this->app->forgetInstance(Identifiers::class);

    expect(app(EventTypes::class)->accountEventFrom('plan_changed'))->toBe(PlanAccountEvent::PlanChanged)
        ->and(app(Identifiers::class)->from('cpf'))->toBe(CpfIdentifier::Cpf);
});
