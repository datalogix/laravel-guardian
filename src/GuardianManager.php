<?php

namespace Datalogix\Guardian;

use Closure;
use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Events\ServingGuardian;
use Datalogix\Guardian\Exceptions\FacadeConfigurationException;
use Datalogix\Guardian\Exceptions\FortressRegistryConfigurationException;
use Datalogix\Guardian\Exceptions\FrameworkConfigurationException;
use Datalogix\Guardian\Framework\FrameworkResolver;
use Datalogix\Guardian\Framework\Inertia\InertiaAdapter;
use Datalogix\Guardian\Framework\Inertia\PageTranslations;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Traits\ForwardsCalls;
use Illuminate\Support\Traits\Macroable;
use ReflectionMethod;
use Throwable;
use ValueError;

/**
 * @mixin Fortress
 */
class GuardianManager
{
    use ForwardsCalls;
    use Macroable {
        __call as macroCall;
    }

    protected ?Fortress $currentFortress = null;

    protected ?string $currentDomain = null;

    protected bool $isCurrentFortressBooted = false;

    /**
     * @var array<string, bool> Method name => whether it configures the fortress.
     */
    protected static array $configurationMethods = [];

    /**
     * @throws FortressRegistryConfigurationException When Guardian already booted.
     * @throws FortressRegistryConfigurationException When another fortress has its id.
     * @throws FrameworkConfigurationException When the fortress has no front-end and `guardian.framework` is not one.
     */
    public function registerFortress(Fortress $fortress): void
    {
        app(FortressRegistry::class)->register($fortress);
    }

    /**
     * @return array<string, Fortress>
     */
    public function getFortresses(): array
    {
        return app(FortressRegistry::class)->all();
    }

    /**
     * @throws FortressRegistryConfigurationException When there is no current fortress and none is the default.
     */
    public function getCurrentOrDefaultFortress(): Fortress
    {
        return $this->getCurrentFortress() ?? $this->getDefaultFortress();
    }

    /**
     * The fortress set as current: by its routes, a queued job or `withCurrentFortress()`, else the one that was the
     * default when the manager was made. `null` when none was then: `getCurrentOrDefaultFortress()` falls back to the
     * default.
     */
    public function getCurrentFortress(): ?Fortress
    {
        return $this->currentFortress;
    }

    /**
     * @throws FortressRegistryConfigurationException When no fortress is the default.
     */
    public function getDefaultFortress(): Fortress
    {
        return app(FortressRegistry::class)->getDefault();
    }

    /**
     * @throws FortressRegistryConfigurationException When no fortress has the id.
     * @throws FortressRegistryConfigurationException When, without an id, no fortress is the default.
     */
    public function getFortress(?string $id = null): Fortress
    {
        return app(FortressRegistry::class)->get($id);
    }

    /**
     * Set by the `SetUpFortress` middleware and the queued jobs; code of the application runs as a fortress's with
     * `withCurrentFortress()`, which brings the previous one back.
     */
    public function setCurrentFortress(?Fortress $fortress): void
    {
        if ($fortress === $this->currentFortress) {
            return;
        }

        $this->currentFortress = $fortress;
        $this->isCurrentFortressBooted = false;
    }

    /**
     * Runs `$callback` as `$fortress`'s, like a route of the application naming one: the previous one comes back
     * afterwards as it was, booted or not.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function withCurrentFortress(Fortress $fortress, Closure $callback): mixed
    {
        [$previous, $wasBooted] = [$this->currentFortress, $this->isCurrentFortressBooted];

        $this->setCurrentFortress($fortress);

        try {
            return $callback();
        } finally {
            [$this->currentFortress, $this->isCurrentFortressBooted] = [$previous, $wasBooted];
        }
    }

    /**
     * The domain the URLs of the fortress are built on, in place of the host of the request: set for the queued jobs,
     * which carry the domain of the request that queued them.
     */
    public function setCurrentDomain(?string $domain): void
    {
        $this->currentDomain = $domain;
    }

    /**
     * The domain set with `setCurrentDomain()`, else the host of the request. Without a request (queue worker,
     * command) there is no host: the given default is used.
     */
    public function getCurrentDomain(?string $default = null): ?string
    {
        if (filled($this->currentDomain)) {
            return $this->currentDomain;
        }

        if (app()->runningInConsole()) {
            return $default;
        }

        return request()->getHost();
    }

    /**
     * Once per request, from `SetUpFortress`: the listeners of `serving()` run only on the routes of a fortress, not
     * when the application boots.
     */
    public function bootCurrentFortress(): void
    {
        if ($this->isCurrentFortressBooted) {
            return;
        }

        // Set first, so a listener using the fortress doesn't boot it again; unset when one throws, so the rest run
        // later.
        $this->isCurrentFortressBooted = true;

        try {
            event(new ServingGuardian($this->getCurrentOrDefaultFortress()));
        } catch (Throwable $exception) {
            $this->isCurrentFortressBooted = false;

            throw $exception;
        }
    }

    /**
     * The classes showing pages with a front-end, for the features of a plugin or in place of the bundled ones.
     *
     * @param  array<string, class-string>  $pages  Page key => Livewire component or Inertia page controller.
     * @param  array<string, string>  $componentNames  For Inertia, page key => component name under the folder, when
     *                                                 its name in studly case is not it, like
     *                                                 `'oauth-connections' => 'OAuthConnections'`.
     *
     * @throws ValueError When `$framework` is not the value of a front-end.
     */
    public function registerPages(Framework|string $framework, array $pages, array $componentNames = []): void
    {
        $framework = $framework instanceof Framework ? $framework : Framework::from($framework);
        $adapter = app(FrameworkResolver::class)->adapter($framework)->addPages($pages);

        if ($componentNames !== [] && $adapter instanceof InertiaAdapter) {
            $adapter->addComponentNames($componentNames);
        }
    }

    /**
     * The lines the Inertia pages of a plugin or of the application translate with t().
     *
     * @param  string|array<int, string>  $lines  A JSON file of lines, or the lines.
     *
     * @throws FrameworkConfigurationException When `$lines` is the path of no file.
     */
    public function registerPageLines(string|array $lines): void
    {
        app(PageTranslations::class)->addLines($lines);
    }

    /**
     * Listens to `ServingGuardian`, dispatched on each request to a route of a fortress, before the page runs.
     *
     * @param  Closure(ServingGuardian): mixed  $callback
     */
    public function serving(Closure $callback): void
    {
        Event::listen(ServingGuardian::class, $callback);
    }

    /**
     * @param  array<int, mixed>  $parameters
     * @return mixed
     *
     * @throws FacadeConfigurationException When `$method` configures the fortress, which it returns.
     */
    public function __call(string $method, array $parameters)
    {
        if (static::hasMacro($method)) {
            return $this->macroCall($method, $parameters);
        }

        if ($this->isConfigurationMethod($method)) {
            throw FacadeConfigurationException::configurationMethodCalled($method);
        }

        return $this->forwardCallTo(
            $this->getCurrentOrDefaultFortress(),
            $method,
            $parameters
        );
    }

    /**
     * The fluent methods of the fortress, told by returning `static`: forwarded, they would change the fortress of the
     * current request, which serves the next ones too in a long-lived worker.
     */
    protected function isConfigurationMethod(string $method): bool
    {
        return static::$configurationMethods[$method] ??= method_exists(Fortress::class, $method)
            && (string) (new ReflectionMethod(Fortress::class, $method))->getReturnType() === 'static';
    }
}
