<?php

namespace Datalogix\Guardian\Contracts;

use Datalogix\Guardian\Fortress;

/**
 * An instance belongs to one fortress: give each fortress its own.
 */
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
     * Once every fortress is registered, only to throw on a configuration that cannot work: it is skipped on the web
     * in production (without `app.debug`) or with cached routes, and on the commands clearing caches or publishing
     * files, so it sets nothing up.
     */
    public function validate(Fortress $fortress): void;
}
