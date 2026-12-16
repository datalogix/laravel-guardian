<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Middleware\RequirePassword;
use Datalogix\Guardian\Tests\Concerns\SendsLivewireUpdates;
use Datalogix\Guardian\Tests\Fixtures\Livewire\Panel;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(SendsLivewireUpdates::class);

pest()->group('livewire');

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()
            ->authenticatedRoutes('panel', function (): void {
                Route::get('/panel', fn () => Blade::render('<livewire:panel />'))->middleware(RequirePassword::class.':default')->name('panel');
            }),
    ]);
});

beforeEach(function () {
    Livewire::component('panel', Panel::class);
});

test('a page opened before its password confirmation expired cannot keep acting', function () {
    $this->actingAs($this->createUser());
    Guardian::getDefaultFortress()->markPasswordConfirmed();
    $snapshot = $this->snapshotOfComponentOn('/panel');

    $this->callOnSnapshot($snapshot, 'ping')->assertOk()->assertJsonPath('components.0.effects.html', fn (string $html): bool => str_contains($html, 'pings: 1'));

    // Confirmed longer ago than `auth.password_timeout`.
    Guardian::getDefaultFortress()->markPasswordConfirmed(time() - (int) config('auth.password_timeout') - 1);

    $this->callOnSnapshot($snapshot, 'ping')->assertRedirect(Guardian::getConfirmPasswordUrl());

    // Back to the page once confirmed, not to the update endpoint.
    expect(session('url.intended'))->toBe(url('/panel'));
});
