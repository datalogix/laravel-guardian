<?php

namespace Datalogix\Guardian\Framework;

use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Exceptions\FrameworkConfigurationException;
use Datalogix\Guardian\Features\Feature;
use Datalogix\Guardian\Fortress;
use Illuminate\Routing\Route;

interface FrameworkAdapter
{
    public function framework(): Framework;

    /**
     * The Composer package the front-end needs, named in the error when it is missing.
     */
    public function package(): string;

    public function isInstalled(): bool;

    /**
     * The class showing `$page` with this front-end: a Livewire component or an Inertia page controller.
     *
     * @return class-string
     *
     * @throws FrameworkConfigurationException When the package of the front-end is missing, or it has no such page.
     */
    public function pageAction(string $page): string;

    /**
     * @param  array<string, class-string>  $pages  Page key => the class showing it with this front-end.
     */
    public function addPages(array $pages): static;

    /**
     * The routes of `$pageRoute` besides itself, like the endpoints its page posts to. `$middleware` is the page's:
     * the adapter keeps what applies to them, and may change the page route (Inertia drops `signed` and throttles).
     *
     * @param  array<int, ?string>|string  $middleware
     */
    public function registerPageRoutes(Feature $feature, Route $pageRoute, array|string $middleware): void;

    /**
     * Once, when the registry takes the fortress, before any request runs its middleware.
     */
    public function prepareFortress(Fortress $fortress): void;

    /**
     * Once every fortress is registered: throws a `ConfigurationException` for what the front-end does not support,
     * like layouts with Inertia.
     */
    public function validateFortress(Fortress $fortress): void;

    /**
     * `$navigate: false` loads the whole page: no `wire:navigate` with Livewire, a full visit with Inertia.
     */
    public function redirect(string $url, bool $intended = false, bool $navigate = true): mixed;

    /**
     * The status the page shows: the next one, or this one at once when a Livewire action stays on it. `$message` is
     * a translation key, translated with `$replace`.
     *
     * @param  array<string, mixed>  $replace
     */
    public function flashStatus(string $message, ?string $type = null, array $replace = []): void;
}
