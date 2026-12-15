<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Contracts\IdentifierType;
use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Exceptions\EnumRegistrationConfigurationException;
use Datalogix\Guardian\Exceptions\IdentifierConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Registries\Identifiers;
use Datalogix\Guardian\Testing\Fixtures\Enums\CpfIdentifier;
use Datalogix\Guardian\Tests\Fixtures\Enums\IntBackedIdentifier;
use Datalogix\Guardian\Tests\Fixtures\Enums\RawEmailIdentifier;

test('the core identifiers are registered', function () {
    expect(app(Identifiers::class)->all())->toBe(Identifier::cases());
    expect(Fortress::make()->identifierType('username')->getIdentifierType())->toBe(Identifier::Username);
});

test('an identifier of a plugin is found by its value', function () {
    Guardian::registerIdentifiers(CpfIdentifier::class);

    expect(Fortress::make()->identifierType('cpf')->getIdentifierType())->toBe(CpfIdentifier::Cpf);
    expect(Fortress::make()->identifierType(CpfIdentifier::Cpf)->getIdentifierType())->toBe(CpfIdentifier::Cpf);
});

test('an unknown value is a mistake', function () {
    expect(fn (): Fortress => Fortress::make()->identifierType('cpf'))
        ->toThrow(IdentifierConfigurationException::class, 'No identifier registered has the value [cpf] (registered: email, login, username): register its enum with `Guardian::registerIdentifiers()`, or give the case of the enum.');
});

test('only enums of identifiers are registered', function () {
    expect(fn () => Guardian::registerIdentifiers(\stdClass::class))
        ->toThrow(EnumRegistrationConfigurationException::class, EnumRegistrationConfigurationException::notAnEnumOf(\stdClass::class, IdentifierType::class)->getMessage());
});

test('an enum not backed by strings is refused', function () {
    expect(fn () => Guardian::registerIdentifiers(IntBackedIdentifier::class))
        ->toThrow(EnumRegistrationConfigurationException::class, EnumRegistrationConfigurationException::notStringBacked(IntBackedIdentifier::class)->getMessage());
});

test('a value already used is refused', function () {
    expect(fn () => Guardian::registerIdentifiers(CpfIdentifier::class, RawEmailIdentifier::class))
        ->toThrow(EnumRegistrationConfigurationException::class, EnumRegistrationConfigurationException::valueInUse('email', RawEmailIdentifier::class, Identifier::class)->getMessage());
});
