<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Concerns\SendsLivewireUpdates;
use Datalogix\Guardian\Tests\Fixtures\Livewire\Panel;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(SendsLivewireUpdates::class);

pest()->group('livewire');

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()
            ->authenticatedRequirement('accept-terms', fn (?Authenticatable $user): bool => $user?->name === 'New terms', fn (): UrlGenerator|string => url('/terms'))
            ->authenticatedRoutes('panel', function (): void {
                Route::get('/panel', fn () => Blade::render('<livewire:panel />'))->name('panel');
            }),
    ]);
});

beforeEach(function () {
    Livewire::component('panel', Panel::class);
});

test('a page opened before a requirement came up cannot keep acting', function () {
    $user = $this->createUser();
    $this->actingAs($user);
    $snapshot = $this->snapshotOfComponentOn('/panel');

    $this->callOnSnapshot($snapshot, 'ping')->assertOk()->assertJsonPath('components.0.effects.html', fn (string $html): bool => str_contains($html, 'pings: 1'));

    $user->forceFill(['name' => 'New terms'])->save();

    $this->callOnSnapshot($snapshot, 'ping')->assertRedirect(url('/terms'));

    // Back to the page once the requirement is met, not to the update endpoint.
    expect(session('url.intended'))->toBe(url('/panel'));
});
