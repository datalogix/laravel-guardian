<?php

namespace Datalogix\Guardian\Tests\Concerns;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Route;

/**
 * For tests of how routes are registered, which `withFortresses()` only shows once registered.
 */
trait LoadsFortressRoutes
{
    protected function loadRoutesOf(Fortress ...$fortresses): void
    {
        $registry = new FortressRegistry;

        foreach ($fortresses as $fortress) {
            $registry->register($fortress);
        }

        $this->app->instance(FortressRegistry::class, $registry);
        Route::setRoutes(new RouteCollection);

        $registry->registerRoutes();

        Route::getRoutes()->refreshNameLookups();
    }
}
