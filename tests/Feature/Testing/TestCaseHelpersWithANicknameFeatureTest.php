<?php

namespace Datalogix\Guardian\Tests\Feature\Testing;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Concerns\UsesNicknameMigration;
use Illuminate\Support\Facades\Schema;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(UsesNicknameMigration::class);

defineEnvironment(function () {
    // Pest binds this closure without the scope of the test case: call() reaches its protected methods.
    $migration = (fn (): string => $this->nicknameMigration())->call($this);

    $this->withFortresses(fn (): array => [Fortress::make()->basic()->migration($migration)]);
});

test('the migrations the fortresses declare are run', function () {
    expect(Schema::hasColumn('users', 'nickname'))->toBeTrue();
});
