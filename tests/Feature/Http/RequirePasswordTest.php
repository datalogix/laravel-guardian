<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'users']);

    $this->withFortresses(fn (): array => [
        Fortress::make()->basic(),
        Fortress::make()->admin()->guard('admin'),
    ]);
});

beforeEach(function () {
    Route::middleware(['web', Guardian::getFortress('admin')->getPasswordConfirmationMiddleware()])
        ->get('/admin/settings', fn (): string => 'settings');
});

test('a route can ask for a more recent confirmation', function () {
    Route::middleware(['web', Guardian::getFortress('admin')->getPasswordConfirmationMiddleware().',300'])
        ->get('/admin/billing', fn (): string => 'billing');
    $this->actingAs($this->createUser(), 'admin');

    Guardian::getFortress('admin')->markPasswordConfirmed(at: time() - 600);

    $this->get('/admin/settings')->assertOk();
    $this->get('/admin/billing')->assertRedirect(Guardian::getFortress('admin')->getConfirmPasswordUrl());
});

test('a json request gets a 423 instead of a redirect', function () {
    $this->getJson('/admin/settings')
        ->assertStatus(423)
        ->assertExactJson(['message' => 'Password confirmation required.']);
});

test('the page asked for is kept for after confirming', function () {
    $this->actingAs($this->createUser(), 'admin');

    $this->get('/admin/settings')->assertRedirect(Guardian::getFortress('admin')->getConfirmPasswordUrl());
    expect(session('url.intended'))->toBe(url('/admin/settings'));
});
