<?php

namespace Datalogix\Guardian;

use Datalogix\Guardian\Exceptions\ConfigurationException;
use Datalogix\Guardian\Exceptions\FortressRegistryConfigurationException;
use Datalogix\Guardian\Exceptions\FrameworkConfigurationException;
use Datalogix\Guardian\Exceptions\RouteConfigurationException;
use Datalogix\Guardian\Support\Routing\FortressRouteRegistrar;
use Datalogix\Guardian\Support\Routing\FortressRoutes;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use WeakMap;

class FortressRegistry
{
    /**
     * @var array<string, Fortress>
     */
    protected array $fortresses = [];

    protected ?Fortress $defaultFortress = null;

    protected bool $isSealed = false;

    /**
     * @var array<string, string> "METHOD domain/uri" => fortress id.
     */
    protected array $claimedRoutes = [];

    /**
     * Those handed to their front-end by any registry: Livewire took their persistent middleware.
     *
     * @var WeakMap<Fortress, true>|null
     */
    protected static ?WeakMap $registered = null;

    /**
     * Whether a registry took the fortress, so its front-end has its persistent middleware.
     */
    public static function isRegistered(Fortress $fortress): bool
    {
        return isset(static::$registered[$fortress]);
    }

    /**
     * Registers the routes of every fortress: called once, by the service provider, unless the routes are cached.
     *
     * @throws FortressRegistryConfigurationException When two fortresses register the same method, domain and path.
     * @throws RouteConfigurationException When a fortress registers a route or route name twice, or takes one of the
     *                                     application.
     */
    public function registerRoutes(): void
    {
        // Laravel 12 matches the routes in the order they were added (13 tries those with a domain first): the
        // fortresses on their own domains go first, so one on every domain doesn't take their requests.
        $onDomains = array_filter($this->fortresses, fn (Fortress $fortress): bool => $fortress->getDomains() !== []);

        // A name given after its route was added is looked up only once Laravel refreshes them, after booting. Once is
        // enough: the routes of the fortresses are added already named.
        Route::getRoutes()->refreshNameLookups();

        foreach ([...$onDomains, ...array_diff_key($this->fortresses, $onDomains)] as $fortress) {
            $routes = [];

            foreach ($fortress->getDomains() ?: [null] as $domain) {
                Route::domain($domain)
                    ->middleware($fortress->getMiddleware())
                    ->name($fortress->generateRouteName(domain: $domain))
                    ->prefix($fortress->getPath())
                    ->group(function () use ($fortress, &$routes): void {
                        $routes = [...$routes, ...(new FortressRouteRegistrar($fortress))->register()];
                    });
            }

            $this->claimRoutes($fortress, $routes);
        }
    }

    /**
     * Laravel silently keeps the last of two identical routes, so a collision must fail here, as soon as the routes of
     * the fortress are added. Only those it registered are claimed, with no scan of every route of the application.
     *
     * @param  list<\Illuminate\Routing\Route>  $routes
     */
    protected function claimRoutes(Fortress $fortress, array $routes): void
    {
        foreach ($routes as $route) {
            if (! FortressRoutes::belongsTo($route, $fortress->getId())) {
                continue;
            }

            foreach (FortressRoutes::conflictKeys($route) as $key) {
                $owner = $this->claimedRoutes[$key] ?? $fortress->getId();

                if ($owner !== $fortress->getId()) {
                    throw FortressRegistryConfigurationException::routeCollision($owner, $fortress->getId(), $key);
                }

                $this->claimedRoutes[$key] = $owner;
            }
        }
    }

    /**
     * @throws FortressRegistryConfigurationException When Guardian already booted.
     * @throws FortressRegistryConfigurationException When another fortress has its id.
     * @throws FrameworkConfigurationException When the fortress has no front-end and `guardian.framework` is not one.
     */
    public function register(Fortress $fortress): void
    {
        if ($this->isSealed) {
            throw FortressRegistryConfigurationException::registeredTooLate($fortress->getId());
        }

        if (isset($this->fortresses[$fortress->getId()])) {
            throw FortressRegistryConfigurationException::duplicate($fortress->getId());
        }

        $this->fortresses[$fortress->getId()] = $fortress;

        // Read once: the names of its routes depend on it.
        $fortress->default($fortress->isDefault());

        $fortress->getFrameworkAdapter()->prepareFortress($fortress);

        static::$registered ??= new WeakMap;
        static::$registered[$fortress] = true;

        if (! $fortress->isDefault()) {
            return;
        }

        $this->resetDefaultFortress();

        // A manager made before starts on the default too: those made later get it from findDefault().
        if (app()->resolved('guardian')) {
            app('guardian')->setCurrentFortress($fortress);
        }
    }

    /**
     * Once Guardian booted, by the service provider: the routes are registered and the fortresses checked, so a later
     * one would have neither.
     */
    public function seal(): void
    {
        $this->isSealed = true;
    }

    protected function resetDefaultFortress(): void
    {
        $this->defaultFortress = null;
    }

    public function reset(): void
    {
        $this->fortresses = [];
        $this->claimedRoutes = [];
        $this->isSealed = false;
        $this->resetDefaultFortress();
    }

    /**
     * @throws FortressRegistryConfigurationException When no fortress is the default.
     */
    public function getDefault(): Fortress
    {
        return $this->findDefault() ?? throw FortressRegistryConfigurationException::noDefault();
    }

    public function findDefault(): ?Fortress
    {
        return $this->defaultFortress ??= Arr::first($this->all(), fn (Fortress $fortress): bool => $fortress->isDefault());
    }

    /**
     * The default without an id. An id nobody registered fails: a mistyped one must not act on the default.
     *
     * @throws FortressRegistryConfigurationException When no fortress has the id.
     * @throws FortressRegistryConfigurationException When, without an id, no fortress is the default.
     */
    public function get(?string $id = null): Fortress
    {
        if ($id === null) {
            return $this->getDefault();
        }

        return $this->fortresses[$id] ?? throw FortressRegistryConfigurationException::unknown($id, array_keys($this->fortresses));
    }

    /**
     * @return array<string, Fortress>
     */
    public function all(): array
    {
        return $this->fortresses;
    }

    /**
     * `$checksSchema` reads the table of the users, to find the column of the identifier.
     *
     * @throws ConfigurationException When a fortress, or the `validate()` of a plugin, finds a configuration that
     *                                cannot work.
     */
    public function validate(bool $checksSchema = true): void
    {
        (new FortressValidator($this->all()))->validate($checksSchema);
    }
}
