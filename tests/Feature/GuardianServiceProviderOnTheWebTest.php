<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Requests\RequestOrigin;
use Datalogix\Guardian\Tests\Fixtures\Enums\IdentifierColumnIdentifier;
use Illuminate\Support\Facades\Schema;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    (fn (): bool => $this->isRunningInConsole = false)->call($app);
    $app->booted(fn () => $this->bootedOrigin = [RequestOrigin::ip(), RequestOrigin::userAgent()]);

    // An identifier without its column.
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->identifierType(IdentifierColumnIdentifier::Identifier)]);
});

// Reading the schema would query the database on every request while developing.
test('the web validates without reading the schema', function () {
    expect(Schema::hasColumn('users', 'identifier'))->toBeFalse();
    expect(Guardian::getIdentifierType())->toBe(IdentifierColumnIdentifier::Identifier);
});

test('a request of the web keeps its ip address and device', function () {
    expect($this->bootedOrigin)->toBe(['127.0.0.1', 'Symfony']);
});
