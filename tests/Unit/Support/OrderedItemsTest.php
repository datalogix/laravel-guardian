<?php

namespace Datalogix\Guardian\Tests\Unit\Support;

use Datalogix\Guardian\Support\Registries\OrderedItems;
use LogicException;

function orderedItems(array $items = ['a' => 1, 'b' => 2]): OrderedItems
{
    return new OrderedItems($items, fn (string $name, string $position): LogicException => new LogicException("{$name} next to {$position}"));
}

test('an item goes last or takes the place of one of the same name', function () {
    $items = orderedItems();

    $items->place('c', 3);
    $items->place('a', 10);

    expect($items->all())->toBe(['a' => 10, 'b' => 2, 'c' => 3]);
});

test('an item goes before or after another', function () {
    $items = orderedItems();

    $items->place('c', 3, before: 'b');
    $items->place('d', 4, after: 'a');

    expect($items->all())->toBe(['a' => 1, 'd' => 4, 'c' => 3, 'b' => 2]);
});

test('a position moves an item already there', function () {
    $items = orderedItems();

    $items->place('a', 1, after: 'b');

    expect($items->all())->toBe(['b' => 2, 'a' => 1]);
});

test('an item next to a removed one goes last', function () {
    $items = orderedItems();

    $items->remove('a');
    $items->place('c', 3, before: 'a');

    expect($items->all())->toBe(['b' => 2, 'c' => 3]);
});

test('a position the list never had throws', function () {
    expect(fn () => orderedItems()->place('c', 3, before: 'missing'))
        ->toThrow(LogicException::class, 'c next to missing');
});

test('an item cannot go both before and after', function () {
    expect(fn () => orderedItems()->place('c', 3, before: 'a', after: 'b'))
        ->toThrow(LogicException::class, '[c] goes before or after another, not both.');
});

test('an item cannot be placed next to itself', function () {
    expect(fn () => orderedItems()->place('a', 1, after: 'a'))
        ->toThrow(LogicException::class, '[a] cannot be placed next to itself.');
});
