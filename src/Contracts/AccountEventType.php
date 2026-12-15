<?php

namespace Datalogix\Guardian\Contracts;

use BackedEnum;

/**
 * A kind of account event, kept by its value: an enum of the core or of a plugin, registered with
 * `Guardian::registerAccountEvents()`. String-backed, with values in snake_case unique across Guardian and the
 * plugins: the registry refuses another backing or a value in use.
 *
 * @property-read string $value
 */
interface AccountEventType extends BackedEnum
{
    /**
     * What happened, translated, for the history, like "Logged in with Google".
     *
     * @param  array<string, mixed>  $details  What it was recorded with, like the `method`, `provider` or `count`.
     */
    public function describe(array $details = []): string;

    public function isFailure(): bool;

    /**
     * Whether whatever keeps the events, like the activity plugin, keeps it unless told otherwise.
     */
    public function isKeptByDefault(): bool;
}
