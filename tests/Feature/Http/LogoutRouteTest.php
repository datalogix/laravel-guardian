<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Events\LoggingOut;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Concerns\PlantsSessionId;
use Illuminate\Support\Facades\Event;

// Logging out works from a plain link (GET) as well as from a form (POST).

uses(PlantsSessionId::class);

dataset('methods', [
    'a link' => ['GET'],
    'a form' => ['POST'],
]);

test('logging out of an inertia fortress clears the history inertia encrypts', function () {
    Guardian::getDefaultFortress()->inertia();
    $this->actingAs($this->createUser());

    $this->get(Guardian::getLogoutFeature()->getUrl());

    expect(session('inertia.clear_history'))->toBeTrue();
})->group('inertia');

test('logging out of a livewire fortress leaves the history of inertia alone', function () {
    Guardian::getDefaultFortress()->livewire();
    $this->actingAs($this->createUser());

    $this->get(Guardian::getLogoutFeature()->getUrl());

    expect(session('inertia.clear_history'))->toBeNull();
})->group('inertia', 'livewire');

test('logging out from an inertia page is a full visit to the login', function () {
    $this->actingAs($this->createUser());

    $this->post(Guardian::getLogoutFeature()->getUrl(), [], ['X-Inertia' => 'true'])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', Guardian::getLoginUrl());

    $this->assertGuest();
})->group('inertia');

test('users without fortress access can still logout', function () {
    $this->actingAs($this->createUser(['can_access' => false]))->post('/logout')->assertRedirect(Guardian::getLoginUrl());

    $this->assertGuest();
});

test('logging out with nobody logged in here leaves the session alone', function (string $method) {
    Event::fake([LoggingOut::class]);
    session()->put('cart', ['book']);

    $this->call($method, '/logout')->assertRedirect(Guardian::getLoginUrl());

    Event::assertNotDispatched(LoggingOut::class);
    expect(session('cart'))->toBe(['book']);
})->with('methods');

test('logging out with nobody logged in here keeps the session id', function () {
    $id = $this->plantSessionId(inTheSession: false);

    $response = $this->post('/logout');

    expect($response->getCookie(config('session.cookie'))->getValue())->toBe($id);
});
