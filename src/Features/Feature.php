<?php

namespace Datalogix\Guardian\Features;

use BackedEnum;
use Closure;
use Datalogix\Guardian\Fortress;
use Illuminate\Routing\Route as RouteInstance;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

abstract class Feature
{
    protected Fortress $fortress;

    protected bool $configured = false;

    protected string|Closure|array|false|null $routeAction = null;

    protected ?string $routeSlug = null;

    protected ?string $routeName = null;

    protected string|Closure|null $response = null;

    protected int|false|null $maxAttempts = null;

    public function __construct(Fortress $fortress)
    {
        $this->fortress = $fortress;
    }

    /**
     * Without arguments it is enabled with its defaults.
     */
    public function configure(
        string|Closure|array|false|null $routeAction = null,
        ?string $routeSlug = null,
        ?string $routeName = null,
        string|Closure|null $response = null,
        int|false|null $maxAttempts = null,
        BackedEnum|string|null $layout = null,
    ): static {
        // Only what is passed changes: a preset, or the same method again, keeps what was set before.
        $this->routeAction = $routeAction ?? $this->routeAction;
        $this->routeSlug = $routeSlug ?? $this->routeSlug ?? $this->defaultRouteSlug();
        $this->routeName = $routeName ?? $this->routeName ?? $this->defaultRouteName();
        $this->response = $response ?? $this->response ?? $this->defaultResponse();
        $this->maxAttempts = $maxAttempts ?? ($this->configured ? $this->maxAttempts : $this->defaultMaxAttempts());
        $this->configured = true;

        if ($layout) {
            $this->fortress->layoutForPage($this->pageName(), $layout);
        }

        return $this;
    }

    protected function resolveComponent(string $name)
    {
        return $this->fortress->getFrameworkAdapter()->pageAction($name);
    }

    /**
     * Resolved lazily, so the framework can still change after a preset enabled the feature.
     */
    public function getRouteAction(): string|Closure|array|false|null
    {
        if ($this->configured && $this->routeAction === null) {
            return $this->defaultRouteAction();
        }

        return $this->routeAction;
    }

    public function getPageName(): string
    {
        return $this->pageName();
    }

    public function getRouteSlug(): string
    {
        return Str::start($this->routeSlug, '/');
    }

    public function getRouteName(): ?string
    {
        return $this->routeName;
    }

    public function getResponse()
    {
        return value($this->response);
    }

    public function getMaxAttempts(): int|false|null
    {
        return $this->maxAttempts;
    }

    /**
     * A page of a signed-in user, like those of the account: it gets the layout of `signedInLayout()`.
     */
    public function usesSignedInLayout(): bool
    {
        return false;
    }

    public function hasFeature(): bool
    {
        $routeAction = $this->getRouteAction();

        return $routeAction !== false && filled($routeAction);
    }

    public function getUrl(array $parameters = []): ?string
    {
        return $this->hasFeature()
            ? $this->fortress->route($this->getRouteName(), $parameters)
            : null;
    }

    public function getEndpointName(string $endpoint): string
    {
        return $this->getRouteName().'.'.$endpoint;
    }

    public function getEndpointUrl(string $endpoint, array $parameters = []): string
    {
        return $this->fortress->route($this->getEndpointName($endpoint), $parameters);
    }

    abstract public function registerRoutes(): void;

    public function registerRoutesIfEnabled(): void
    {
        if ($this->hasFeature()) {
            $this->registerRoutes();
        }
    }

    protected function registerRoute(string $method, string $path, array|string $middleware = []): RouteInstance
    {
        return Route::{$method}($path, $this->getRouteAction())
            ->middleware(array_filter(Arr::wrap($middleware)))
            ->name($this->getRouteName());
    }

    protected function registerPageRoute(string $path, array|string $middleware = []): void
    {
        $this->registerRoute('get', $path, $middleware);

        $this->fortress->getFrameworkAdapter()->registerPageRoutes($this, $middleware);
    }

    protected function throttleMiddleware(?int $maxAttempts = null): ?string
    {
        $maxAttempts ??= $this->getMaxAttempts() ?: null;

        // Prefixed: without it, every route throttled the same way counts the same requests of an IP.
        return $maxAttempts ? "throttle:{$maxAttempts},1,guardian:{$this->fortress->getId()}:{$this->pageName()}:" : null;
    }

    abstract protected function defaultRouteAction();

    abstract protected function defaultRouteSlug(): string;

    abstract protected function defaultRouteName(): string;

    abstract protected function defaultResponse(): string;

    abstract protected function defaultMaxAttempts(): int|false;

    abstract protected function pageName(): string;
}
