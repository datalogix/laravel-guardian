<?php

namespace Datalogix\Guardian\Tests\Unit\Support;

use Datalogix\Guardian\Support\Registries\NamedConditions;

test('a condition of the same name takes the place of the first', function () {
    $conditions = new NamedConditions(['plans' => fn (): bool => false]);

    $conditions->put('plans', fn (): bool => true);

    expect($conditions->passing())->toBe(['plans']);
});

test('a removed condition no longer passes', function () {
    $conditions = new NamedConditions(['plans' => fn (): bool => true, 'billing' => fn (): bool => true]);

    $conditions->remove('plans');

    expect($conditions->passing())->toBe(['billing']);
});

test('removing an unknown name changes nothing', function () {
    $conditions = new NamedConditions(['plans' => fn (): bool => true]);

    $conditions->remove('missing');

    expect($conditions->passing())->toBe(['plans']);
});

test('the passing names keep their order and get the arguments', function () {
    $conditions = new NamedConditions;
    $conditions->put('second', fn (int $value): bool => $value > 1);
    $conditions->put('first', fn (int $value): bool => $value > 0);
    $conditions->put('never', fn (int $value): bool => $value > 9);

    expect($conditions->passing(2))->toBe(['second', 'first'])
        ->and($conditions->passing(1))->toBe(['first']);
});

test('any is true once one passes and false without conditions', function () {
    $conditions = new NamedConditions;

    expect($conditions->any())->toBeFalse();

    $conditions->put('plans', fn (string $id): bool => $id === 'admin');

    expect($conditions->any('admin'))->toBeTrue()
        ->and($conditions->any('default'))->toBeFalse();
});
