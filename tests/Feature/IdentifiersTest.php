<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Enums\IdentifierKey;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Identifiers;
use Datalogix\Guardian\Tests\Fixtures\DuplicateEmailIdentifier;
use Datalogix\Guardian\Tests\Fixtures\RegistrationIdentifier;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use InvalidArgumentException;
use ValueError;

class IdentifiersTest extends TestCase
{
    public function test_the_core_identifiers_are_registered(): void
    {
        $this->assertSame(IdentifierKey::cases(), app(Identifiers::class)->all());
        $this->assertSame(IdentifierKey::Username, Fortress::make()->identifierKey('username')->getIdentifierKey());
    }

    public function test_an_identifier_of_a_plugin_is_found_by_its_value(): void
    {
        Guardian::registerIdentifiers(RegistrationIdentifier::class);

        $this->assertSame(RegistrationIdentifier::Registration, Fortress::make()->identifierKey('registration')->getIdentifierKey());
        $this->assertSame(RegistrationIdentifier::Registration, Fortress::make()->identifierKey(RegistrationIdentifier::Registration)->getIdentifierKey());
    }

    public function test_an_unknown_value_is_a_mistake(): void
    {
        $this->expectException(ValueError::class);
        $this->expectExceptionMessage('Guardian::registerIdentifiers()');

        Fortress::make()->identifierKey('registration');
    }

    public function test_only_enums_of_identifiers_are_registered(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('must be an enum implementing');

        Guardian::registerIdentifiers(\stdClass::class);
    }

    public function test_a_value_already_used_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('already used by');

        app(Identifiers::class)->add(RegistrationIdentifier::class)->add(DuplicateEmailIdentifier::class);
    }
}
