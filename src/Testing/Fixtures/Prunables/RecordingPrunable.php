<?php

namespace Datalogix\Guardian\Testing\Fixtures\Prunables;

use Datalogix\Guardian\Contracts\Prunable;
use Datalogix\Guardian\Fortress;

/**
 * Prunes nothing and always counts 3, so the output of `guardian:prune` is known (`3 plan(s)`). TestCase empties
 * `$runs` after each test.
 */
class RecordingPrunable implements Prunable
{
    /**
     * @var array<int, array{0: array<int, string>, 1: int|null}> The IDs of the fortresses and the days of each run.
     */
    public static array $runs = [];

    public function prune(array $fortresses, ?int $days = null): int
    {
        static::$runs[] = [array_map(fn (Fortress $fortress): string => $fortress->getId(), $fortresses), $days];

        return 3;
    }

    public function describeCount(int $count): string
    {
        return "{$count} plan(s)";
    }
}
