<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Middleware\AuthenticateSession;
use Illuminate\Auth\GenericUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()
            ->sessionCheck('name', fn (Model $user, Fortress $fortress): bool => $user->name !== 'Blocked'),
    ]);
});

test('a session stays while the check passes', function () {
    $this->actingAs($this->createUser(['name' => 'Ana']));

    $this->get(Guardian::getConfirmPasswordFeature()->getUrl())->assertOk();
    $this->assertAuthenticated();
});

test('a session the check refuses is logged out', function () {
    $this->actingAs($this->createUser(['name' => 'Blocked']));

    $this->get(Guardian::getConfirmPasswordFeature()->getUrl())->assertRedirect(url('/login'));
    $this->assertGuest();
});

test('a request without a session is not checked', function () {
    Route::middleware(AuthenticateSession::class)->get('/api/me', fn (): string => 'me');
    $this->actingAs($this->createUser(['name' => 'Blocked']));

    $this->get('/api/me')->assertOk();
    $this->assertAuthenticated();
});

test('a user that is not a model is not checked', function () {
    Route::middleware(['web', AuthenticateSession::class])->get('/reports', fn (): string => 'reports');
    $this->actingAs(new GenericUser(['id' => 1, 'name' => 'Blocked', 'password' => '']));

    $this->get('/reports')->assertOk();
    $this->assertAuthenticated();
});
