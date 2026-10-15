<?php

namespace Datalogix\Guardian\Contracts;

use Datalogix\Guardian\Fortress;

interface Plugin
{
    /**
     * Unique within a fortress: a second plugin with the same ID fails.
     */
    public function getId(): string;

    /**
     * When added to the fortress: what the plugin adds to it, so what comes after in the chain can use or
     * move it. The ID of the fortress may not be set yet.
     */
    public function register(Fortress $fortress): void;

    /**
     * Whenever the fortress boots: on each request it serves, before the callbacks of `bootUsing()`.
     */
    public function boot(Fortress $fortress): void;

    /**
     * Once every fortress is registered: throws on a configuration that cannot work.
     */
    public function validate(Fortress $fortress): void;
}
