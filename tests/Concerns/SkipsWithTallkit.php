<?php

namespace Datalogix\Guardian\Tests\Concerns;

use TALLKit\TALLKitServiceProvider;

/**
 * For tests of the status as the plain Blade views read it (`status` and `status_type`). With tallkit installed, the
 * status is flashed by tallkit, in its format, which `tests/Tallkit` covers.
 */
trait SkipsWithTallkit
{
    protected function skipWithTallkit(): void
    {
        if (class_exists(TALLKitServiceProvider::class)) {
            $this->markTestSkipped('datalogix/tallkit is installed: the status is flashed in its format.');
        }
    }
}
