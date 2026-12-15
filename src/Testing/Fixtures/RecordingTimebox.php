<?php

namespace Datalogix\Guardian\Testing\Fixtures;

use Illuminate\Support\Timebox;

/**
 * Records the durations it was asked to enforce, and whether each call answered early, without waiting for them.
 */
class RecordingTimebox extends Timebox
{
    /**
     * @var array<int, int>
     */
    public array $microseconds = [];

    /**
     * @var array<int, bool>
     */
    public array $earlyReturns = [];

    public function call(callable $callback, int $microseconds)
    {
        $this->microseconds[] = $microseconds;
        $this->earlyReturn = false;

        try {
            return $callback($this);
        } finally {
            $this->earlyReturns[] = $this->earlyReturn;
        }
    }
}
