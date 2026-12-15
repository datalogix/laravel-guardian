<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Concerns\SendsLivewireUpdates;
use Datalogix\Guardian\Tests\Fixtures\Livewire\Panel;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(SendsLivewireUpdates::class);

pest()->group('livewire');

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()
            ->sessionCheck('not-blocked', fn (Authenticatable $user): bool => $user->name !== 'Blocked')
            ->authenticatedRoutes('panel', function (): void {
                Route::get('/panel', fn () => Blade::render('<livewire:panel />'))->name('panel');
            }),
    ]);
});

beforeEach(function () {
    Livewire::component('panel', Panel::class);
});

test('a page opened before logging out cannot keep acting', function () {
    $this->actingAs($this->createUser());
    $snapshot = $this->snapshotOfComponentOn('/panel');

    Auth::logout();

    $this->callOnSnapshot($snapshot, 'ping')->assertRedirect(url('/login'));
});

test('a page opened before its session failed a check cannot keep acting', function () {
    $user = $this->createUser();
    $this->actingAs($user);
    $snapshot = $this->snapshotOfComponentOn('/panel');

    $this->callOnSnapshot($snapshot, 'ping')->assertOk()->assertJsonPath('components.0.effects.html', fn (string $html): bool => str_contains($html, 'pings: 1'));

    $user->forceFill(['name' => 'Blocked'])->save();

    $this->callOnSnapshot($snapshot, 'ping')->assertRedirect(url('/login'));

    expect(Auth::check())->toBeFalse();
});
