<?php

namespace Datalogix\Guardian\Tests\Unit\Support;

use Datalogix\Guardian\Support\Database\GuardianColumns;
use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Builder;

beforeEach(function () {
    // A closure of the test case, as PHPUnit's stubs are made by its protected methods.
    $this->schema = function (string $driver): Builder {
        $schema = $this->createStub(Builder::class);
        $schema->method('getConnection')->willReturn($this->createConfiguredStub(Connection::class, ['getDriverName' => $driver]));
        $schema->method('getColumns')->willReturn([
            ['name' => 'nickname', 'comment' => GuardianColumns::COMMENT],
            ['name' => 'bio', 'comment' => null],
            ['name' => 'avatar', 'comment' => 'Added by the application.'],
        ]);

        return $schema;
    };
});

test('only the columns with the comment of Guardian are its own', function (string $driver) {
    expect(GuardianColumns::marked(($this->schema)($driver), 'users', ['nickname', 'bio', 'avatar', 'missing']))->toBe(['nickname']);
})->with(['mysql', 'mariadb', 'pgsql']);

test('a database without comments has none of its columns', function (string $driver) {
    expect(GuardianColumns::marked(($this->schema)($driver), 'users', ['nickname']))->toBe([]);
})->with(['sqlite', 'sqlsrv']);
