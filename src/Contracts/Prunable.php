<?php

namespace Datalogix\Guardian\Contracts;

use Datalogix\Guardian\Fortress;

/**
 * What `guardian:prune` deletes every day: rows and files no longer needed.
 */
interface Prunable
{
    /**
     * @param  array<int, Fortress>  $fortresses  Every fortress registered: one may keep what another did.
     * @param  int|null  $days  Given to the command (`--days=name=N`), in place of its configuration.
     */
    public function prune(array $fortresses, ?int $days = null): int;

    /**
     * For the output of the command: `3 plan(s)`.
     */
    public function describe(int $count): string;
}
