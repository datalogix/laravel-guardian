<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Middleware\EnsureAuthenticatedRequirements;
use Datalogix\Guardian\Tests\Concerns\LoadsFortressRoutes;
use Illuminate\Support\Facades\Route;

uses(LoadsFortressRoutes::class);

function multiDomainFortress(): Fortress
{
    return Fortress::make()->basic()
        ->domains(['one.test', 'two.test'])
        ->emailVerification()
        ->authenticatedRoutes('dashboard', function (Fortress $fortress): void {
            Route::get('/dashboard', fn (): string => 'dashboard')->name('dashboard');
            Route::get('/billing', fn (): string => 'billing')
                ->middleware($fortress->getPasswordConfirmationMiddleware())
                ->name('billing');
        });
}

test('the authenticated requirements guard the pages of each domain', function () {
    $this->loadRoutesOf(multiDomainFortress());

    expect(Route::getRoutes()->getByName('one.test.dashboard')->gatherMiddleware())->toContain(EnsureAuthenticatedRequirements::class.':default');
    expect(Route::getRoutes()->getByName('two.test.dashboard')->gatherMiddleware())->toContain(EnsureAuthenticatedRequirements::class.':default');
});

test('an unverified user goes to the prompt of the domain of the request', function () {
    $this->loadRoutesOf(multiDomainFortress());
    $this->actingAs($this->createUser(['email_verified_at' => null]));

    // The console has no host: the domain of the request is given as a request would.
    foreach (['one.test', 'two.test'] as $domain) {
        Guardian::setCurrentDomain($domain);

        $this->get("http://{$domain}/dashboard")->assertRedirect(route("{$domain}.auth.email-verification.prompt"));
    }
});

test('the password confirmation middleware points to the page of the domain', function () {
    $fortress = multiDomainFortress()->passwordConfirmation(middlewareName: 'password.confirm');

    $this->loadRoutesOf($fortress);

    foreach (['one.test', 'two.test'] as $domain) {
        expect(Route::getRoutes()->getByName("{$domain}.billing")->gatherMiddleware())->toContain("password.confirm:{$domain}.auth.password.confirm");
    }
});
