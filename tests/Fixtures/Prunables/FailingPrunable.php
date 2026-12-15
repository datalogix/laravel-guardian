<?php

namespace Datalogix\Guardian\Tests\Fixtures\Prunables;

use Datalogix\Guardian\Contracts\Prunable;
use RuntimeException;

/**
 * Fails on every run, like a plugin whose table is missing.
 */
class FailingPrunable implements Prunable
{
    public function prune(array $fortresses, ?int $days = null): int
    {
        throw new RuntimeException('The table is gone.');
    }

    public function describeCount(int $count): string
    {
        return "{$count} thing(s)";
    }
}
