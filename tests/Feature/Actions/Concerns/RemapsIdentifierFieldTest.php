<?php

namespace Datalogix\Guardian\Tests\Feature\Actions\Concerns;

use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Concerns\RemapsIdentifierFieldHarness;
use Datalogix\Guardian\Tests\Fixtures\Enums\IdentifierColumnIdentifier;

uses(RemapsIdentifierFieldHarness::class);

it('returns the data unchanged when the field is missing', function () {
    $data = ['password' => 'secret'];

    expect($this->harness()->remap($data))->toBe($data);
});

it('remaps the identifier to the configured identifier column', function () {
    $result = $this->harness()->remap(['identifier' => ' User@Example.com ']);

    expect($result)->toBe(['email' => 'user@example.com']);
});

test('an email given next to the identifier is normalized too', function () {
    expect($this->harness()->remap(['email' => ' User@Example.com ', 'password' => 'secret']))->toBe(['email' => 'user@example.com', 'password' => 'secret']);
});

test('an identifier kept in a column named identifier stays there', function () {
    Guardian::getDefaultFortress()->identifierType(IdentifierColumnIdentifier::Identifier);

    expect($this->harness()->remap(['identifier' => ' jdoe ']))->toBe(['identifier' => 'jdoe']);
});
