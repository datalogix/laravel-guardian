<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Support\Database\HasTable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('a missing table is looked for again and a found one is remembered', function () {
    $service = new class
    {
        use HasTable;

        public function table(): string
        {
            return 'plans';
        }
    };

    expect($service->isAvailable())->toBeFalse();

    Schema::create('plans', fn (Blueprint $table) => $table->id());

    expect($service->isAvailable())->toBeTrue();

    Schema::drop('plans');

    expect($service->isAvailable())->toBeTrue();
});

test('the table is on the connection of guardian', function () {
    config([
        'database.connections.plugins' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        'guardian.database_connection' => 'plugins',
    ]);

    Schema::connection('plugins')->create('plans', fn (Blueprint $table) => $table->id());
    DB::connection('plugins')->table('plans')->insert(['id' => 7]);

    $service = new class
    {
        use HasTable;

        public function table(): string
        {
            return 'plans';
        }

        public function ids(): array
        {
            return $this->query()->pluck('id')->all();
        }
    };

    expect($service->connectionName())->toBe('plugins')
        ->and($service->isAvailable())->toBeTrue()
        ->and($service->ids())->toBe([7])
        ->and(Schema::hasTable('plans'))->toBeFalse();
});
