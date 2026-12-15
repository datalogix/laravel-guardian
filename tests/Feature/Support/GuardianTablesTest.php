<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Exceptions\TableConfigurationException;
use Datalogix\Guardian\Support\Database\GuardianTables;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

test('a table already created is kept only with every column', function () {
    $schema = Schema::connection(null);

    expect(GuardianTables::isAlreadyCreated($schema, 'plans', ['id', 'name']))->toBeFalse();

    Schema::create('plans', fn (Blueprint $table) => $table->id());

    expect(GuardianTables::isAlreadyCreated($schema, 'plans', ['id']))->toBeTrue()
        ->and(fn (): bool => GuardianTables::isAlreadyCreated($schema, 'plans', ['id', 'name']))
        ->toThrow(TableConfigurationException::class, TableConfigurationException::missingColumns('plans', ['name'])->getMessage());
});

test('the columns of a table already created are compared whatever their case', function (string $created, string $expected) {
    Schema::create('plans', function (Blueprint $table) use ($created): void {
        $table->id();
        $table->string($created);
    });

    expect(GuardianTables::isAlreadyCreated(Schema::connection(null), 'plans', ['id', $expected]))->toBeTrue();
})->with([
    'in the table' => ['Name', 'name'],
    'in the migration' => ['name', 'Name'],
]);
