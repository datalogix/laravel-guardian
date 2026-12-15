<?php

namespace Datalogix\Guardian\Contracts;

use Datalogix\Guardian\Fortress;

/**
 * What `guardian:prune` deletes, daily while it is scheduled: rows and files no longer needed. It runs once per name,
 * not per fortress, and one that throws is reported without keeping the others from running.
 */
interface Prunable
{
    /**
     * @param  array<int, Fortress>  $fortresses  Every fortress registered, those not using it included: it reads the
     *                                            configuration of each from them, and one may keep what another did.
     * @param  int|null  $days  Given to the command (`--days=name=N`, 0 or more), in place of its configuration.
     * @return int How many it deleted, given to `describeCount()`.
     */
    public function prune(array $fortresses, ?int $days = null): int;

    /**
     * Its part of the output of the command, like `3 plans` in "Pruned 3 plans and 2 devices.".
     */
    public function describeCount(int $count): string;
}
