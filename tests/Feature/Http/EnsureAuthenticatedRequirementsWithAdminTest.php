<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Middleware\EnsureAuthenticatedRequirements;
use Datalogix\Guardian\Http\Middleware\SetUpFortress;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic(),
        Fortress::make()->admin()->authenticatedRequirement('accept-terms', fn (?Authenticatable $user): bool => $user?->name === 'New terms', fn (): UrlGenerator|string => url('/admin/terms')),
    ]);
});

test('a route of the application checks the requirements of the fortress it names', function () {
    Route::middleware(['web', 'auth', Guardian::getFortress('admin')->getAuthenticatedRequirementsMiddleware()])
        ->get('/reports', fn (): ?string => Guardian::getCurrentFortress()?->getId());
    $this->actingAs($this->createUser(['name' => 'New terms']));
    $this->get('/reports')->assertRedirect(url('/admin/terms'));

    // The fortress named is the current one for the rest of the request.
    $this->actingAs($this->createUser());
    $this->get('/reports')->assertOk()->assertSeeText('admin');
});

test('without a fortress it checks the current one', function () {
    Route::middleware(['web', SetUpFortress::class.':admin', 'auth', EnsureAuthenticatedRequirements::class])
        ->get('/reports', fn (): string => 'reports');
    $this->actingAs($this->createUser(['name' => 'New terms']));

    $this->get('/reports')->assertRedirect(url('/admin/terms'));
});
