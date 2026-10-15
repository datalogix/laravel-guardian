<?php

namespace Datalogix\Guardian\Contracts;

use BackedEnum;

/**
 * A kind of account event, kept by its value: an enum of the core or of a plugin, registered with `Guardian::registerAccountEvents()`.
 */
interface AccountEventType extends BackedEnum
{
    /**
     * @param  array<string, mixed>  $details  What it was kept with, like the `method`, `provider` or `count`.
     */
    public function describe(array $details = []): string;

    public function isFailure(): bool;

    /**
     * Kept unless a fortress or the config says otherwise.
     */
    public function isKeptByDefault(): bool;
}
