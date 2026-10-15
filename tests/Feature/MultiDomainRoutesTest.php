<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Route;

class MultiDomainRoutesTest extends TestCase
{
    protected function loadRoutesOf(Fortress $fortress): void
    {
        $registry = new FortressRegistry;
        $registry->register($fortress);

        $this->app->instance(FortressRegistry::class, $registry);
        Route::setRoutes(new RouteCollection);

        require dirname(__DIR__, 2).'/routes/web.php';

        Route::getRoutes()->refreshNameLookups();
    }

    protected function fortress(): Fortress
    {
        return Fortress::make()->basic()
            ->domains(['one.test', 'two.test'])
            ->emailVerification()
            ->authenticatedRoutes(function (Fortress $fortress) {
                Route::get('/dashboard', fn () => 'dashboard')->name('dashboard');
                Route::get('/billing', fn () => 'billing')
                    ->middleware($fortress->getPasswordConfirmationMiddleware())
                    ->name('billing');
            });
    }

    public function test_the_verified_middleware_of_each_domain_points_to_its_own_prompt(): void
    {
        $this->loadRoutesOf($this->fortress());

        $this->assertContains('verified:one.test.auth.email-verification.prompt', Route::getRoutes()->getByName('one.test.dashboard')->gatherMiddleware());
        $this->assertContains('verified:two.test.auth.email-verification.prompt', Route::getRoutes()->getByName('two.test.dashboard')->gatherMiddleware());
    }

    public function test_the_domain_of_the_routes_wins_over_the_host_of_the_request(): void
    {
        Guardian::setCurrentDomain('one.test');

        $this->loadRoutesOf($this->fortress());

        $this->assertContains('verified:two.test.auth.email-verification.prompt', Route::getRoutes()->getByName('two.test.dashboard')->gatherMiddleware());
    }

    public function test_the_password_confirmation_middleware_points_to_the_page_of_the_domain(): void
    {
        $fortress = $this->fortress()->passwordConfirmation(middlewareName: 'password.confirm');

        $this->loadRoutesOf($fortress);

        $this->assertContains('password.confirm:two.test.auth.password.confirm', Route::getRoutes()->getByName('two.test.billing')->gatherMiddleware());
    }
}
