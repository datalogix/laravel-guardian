<?php

namespace Datalogix\Guardian\Tests\Feature\Commands;

use Datalogix\Guardian\Contracts\Prunable;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Prunables\RecordingPrunable;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(function (): array {
        $invoices = new class implements Prunable
        {
            public function prune(array $fortresses, ?int $days = null): int
            {
                return 1;
            }

            public function describeCount(int $count): string
            {
                return "{$count} invoice(s)";
            }
        };

        return [Fortress::make()->basic()->prunable('invoices', $invoices)->prunable('plans', RecordingPrunable::class)];
    });
});

it('prunes everything at once', function () {
    $this->artisan('guardian:prune')
        ->expectsOutput('Pruned 1 invoice(s) and 3 plan(s).')
        ->assertSuccessful();

    expect(RecordingPrunable::$runs)->toBe([[['default'], null]]);
});

test('the days can be given', function () {
    $this->artisan('guardian:prune', ['--days' => ['plans=5']])->assertSuccessful();

    expect(RecordingPrunable::$runs)->toBe([[['default'], 5]]);
});

test('zero days are a whole number', function () {
    $this->artisan('guardian:prune', ['--days' => ['plans=0']])->assertSuccessful();

    expect(RecordingPrunable::$runs)->toBe([[['default'], 0]]);
});

test('days that are not a whole number prune nothing', function (string $days) {
    $this->artisan('guardian:prune', ['--days' => [$days]])
        ->expectsOutput('The days of [plans] must be a whole number, 0 or more.')
        ->assertFailed();

    expect(RecordingPrunable::$runs)->toBe([]);
})->with([
    'a word' => ['plans=ninety'],
    'below zero' => ['plans=-1'],
    'a fraction' => ['plans=1.5'],
    'no days' => ['plans'],
]);

test('an unknown name prunes nothing', function () {
    $this->artisan('guardian:prune', ['--days' => ['plan=5']])
        ->expectsOutput('There is nothing named [plan] to prune: use one of invoices, plans.')
        ->assertFailed();

    expect(RecordingPrunable::$runs)->toBe([]);
});

test('days given twice prune nothing', function () {
    $this->artisan('guardian:prune', ['--days' => ['plans=5', 'plans=30']])
        ->expectsOutput('The days of [plans] are given more than once.')
        ->assertFailed();

    expect(RecordingPrunable::$runs)->toBe([]);
});
