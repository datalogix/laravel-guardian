<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->inertia()->product()->default()->emailVerification(isRequired: false)
            ->authenticatedRequirement('accept-terms', fn (?Authenticatable $user): bool => $user?->name === 'New terms', fn () => request('to', url('/terms')))
            ->authenticatedRoutes('panel', function (): void {
                Route::get('/panel', fn (): string => 'panel')->name('panel');
            }),
    ]);
});

test('a requirement on the same host stays a redirect', function () {
    $this->actingAs($this->createUser(['name' => 'New terms']));

    $this->inertiaGet('/panel')->assertRedirect(url('/terms'));
});

test('a requirement on another host is a full page visit', function () {
    $this->actingAs($this->createUser(['name' => 'New terms']));

    $this->inertiaGet('/panel?to='.urlencode('https://legal.example.org/terms'))
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', 'https://legal.example.org/terms');
});
