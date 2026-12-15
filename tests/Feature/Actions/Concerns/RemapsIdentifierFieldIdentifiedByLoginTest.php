<?php

namespace Datalogix\Guardian\Tests\Feature\Actions\Concerns;

use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Concerns\RemapsIdentifierFieldHarness;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(RemapsIdentifierFieldHarness::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->identifierType(Identifier::LoginName)]);
});

it('moves the identifier to the login column of that identifier', function () {
    expect($this->harness()->remap(['identifier' => 'jdoe-account']))->toBe(['login' => 'jdoe-account']);
});
