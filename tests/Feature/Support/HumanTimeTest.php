<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Support\HumanTime;
use Illuminate\Support\Facades\Exceptions;

it('says how long ago and when', function () {
    $this->travelTo('2026-10-07 14:03:00');

    expect(app(HumanTime::class)->describe('2026-10-07 13:58:00'))->toBe(['ago' => '5 minutes ago', 'at' => 'October 7, 2026 1:58 PM']);
});

it('follows the language of the request', function () {
    $this->travelTo('2026-10-07 14:03:00');
    app()->setLocale('pt_BR');

    expect(app(HumanTime::class)->describe('2026-10-07 13:58:00')['ago'])->toBe('há 5 minutos');
});

it('follows the time zone of whoever reads', function () {
    $this->travelTo('2026-10-07 14:03:00');
    app(HumanTime::class)->timezoneUsing(fn (): string => 'America/Sao_Paulo');

    expect(app(HumanTime::class)->describe('2026-10-07 13:58:00')['at'])->toBe('October 7, 2026 10:58 AM');
});

test('a time zone of no use keeps the one of the application', function (?string $timezone) {
    $this->travelTo('2026-10-07 14:03:00');
    app(HumanTime::class)->timezoneUsing(fn (): ?string => $timezone);

    expect(app(HumanTime::class)->describe('2026-10-07 13:58:00')['at'])->toBe('October 7, 2026 1:58 PM');
})->with(['invalid' => ['Foo/Bar'], 'empty' => [''], 'none' => [null]]);

test('an invalid time zone is not reported', function () {
    Exceptions::fake();
    app(HumanTime::class)->timezoneUsing(fn (): string => 'Foo/Bar');

    app(HumanTime::class)->describe('2026-10-07 13:58:00');

    Exceptions::assertNothingReported();
});

test('nothing stays nothing', function () {
    expect(app(HumanTime::class)->describe(null))->toBeNull()
        ->and(app(HumanTime::class)->describe(''))->toBeNull();
});

test('a time zone set for one request does not reach the next', function () {
    app(HumanTime::class)->timezoneUsing(fn (): string => 'America/Sao_Paulo');

    app()->forgetScopedInstances();

    $this->travelTo('2026-10-07 14:03:00');
    expect(app(HumanTime::class)->describe('2026-10-07 13:58:00')['at'])->toBe('October 7, 2026 1:58 PM');
});
