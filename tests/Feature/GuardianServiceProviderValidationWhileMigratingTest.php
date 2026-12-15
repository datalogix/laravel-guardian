<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Fixtures\Enums\IdentifierColumnIdentifier;
use Illuminate\Support\Facades\Schema;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->argv = $_SERVER['argv'];
    $_SERVER['argv'] = ['artisan', 'migrate'];

    // An identifier without its column.
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->identifierType(IdentifierColumnIdentifier::Identifier)]);
});

afterEach(function () {
    $_SERVER['argv'] = $this->argv;
});

// The command that makes the column has to run before the column is there.
test('migrating boots without the column of the identifier', function () {
    expect(Schema::hasColumn('users', 'identifier'))->toBeFalse();
    expect(Guardian::getIdentifierType())->toBe(IdentifierColumnIdentifier::Identifier);
});
