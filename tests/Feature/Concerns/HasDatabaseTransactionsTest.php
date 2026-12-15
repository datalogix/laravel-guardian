<?php

namespace Datalogix\Guardian\Tests\Feature\Concerns;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\OtherConnectionAdmin;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

test('the callback runs in a transaction', function () {
    $level = Fortress::make()->wrapInDatabaseTransaction(fn () => DB::transactionLevel());

    expect($level)->toBe(1);
    expect(DB::transactionLevel())->toBe(0);
});

test('the callback runs without a transaction when disabled', function () {
    $level = Fortress::make()->databaseTransactions(false)->wrapInDatabaseTransaction(fn () => DB::transactionLevel());

    expect($level)->toBe(0);
});

test('the transaction is on the connections of the users and of guardians tables', function () {
    config([
        'database.connections.admins' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        'auth.providers.admins' => ['driver' => 'eloquent', 'model' => OtherConnectionAdmin::class],
        'auth.guards.admin' => ['driver' => 'session', 'provider' => 'admins'],
    ]);

    $levels = Fortress::make()->guard('admin')->wrapInDatabaseTransaction(fn (): array => [
        'admins' => DB::connection('admins')->transactionLevel(),
        'default' => DB::transactionLevel(),
    ]);

    // Guardian's tables are on the default connection.
    expect($levels)->toBe(['admins' => 1, 'default' => 1]);
});

test('the transaction is also on guardians connection when it is another', function () {
    config([
        'database.connections.plugins' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        'guardian.database_connection' => 'plugins',
    ]);

    $levels = Fortress::make()->wrapInDatabaseTransaction(fn (): array => [
        'plugins' => DB::connection('plugins')->transactionLevel(),
        'default' => DB::transactionLevel(),
    ]);

    expect($levels)->toBe(['plugins' => 1, 'default' => 1]);
});

test('a failure rolls back both the users and guardians connections', function () {
    config([
        'database.connections.plugins' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        'guardian.database_connection' => 'plugins',
    ]);
    Schema::connection('plugins')->create('records', fn (Blueprint $table) => $table->id());
    $user = $this->createUser(['name' => 'Ana']);

    expect(fn () => Fortress::make()->wrapInDatabaseTransaction(function () use ($user): void {
        $user->update(['name' => 'Bia']);
        DB::connection('plugins')->table('records')->insert(['id' => 1]);

        throw new RuntimeException('Failed.');
    }))->toThrow(RuntimeException::class, 'Failed.');

    expect($user->fresh()->name)->toBe('Ana');
    expect(DB::connection('plugins')->table('records')->count())->toBe(0);
    expect(DB::connection('plugins')->transactionLevel())->toBe(0);
});

test('a guard without a provider uses the default connection', function () {
    Auth::viaRequest('providerless', fn (): null => null);
    config(['auth.guards.api' => ['driver' => 'providerless']]);

    $level = Fortress::make()->guard('api')->wrapInDatabaseTransaction(fn () => DB::transactionLevel());

    expect($level)->toBe(1);
});

test('a condition gets the fortress', function () {
    $fortress = Fortress::make()->id('app')->databaseTransactions(fn (Fortress $given): bool => $given->getId() === 'app');

    expect($fortress->wrapInDatabaseTransaction(fn () => DB::transactionLevel()))->toBe(1);
});

test('a condition returning false runs the callback without a transaction', function () {
    $level = Fortress::make()->databaseTransactions(fn (): bool => false)->wrapInDatabaseTransaction(fn () => DB::transactionLevel());

    expect($level)->toBe(0);
});
