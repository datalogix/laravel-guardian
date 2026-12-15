<?php

namespace Datalogix\Guardian\Tests\Concerns;

trait FakesRunningInConsole
{
    protected function runningInConsole(bool $runningInConsole): void
    {
        // runningInConsole() is memoized when the application boots.
        (fn (): bool => $this->isRunningInConsole = $runningInConsole)->call($this->app);
    }
}
