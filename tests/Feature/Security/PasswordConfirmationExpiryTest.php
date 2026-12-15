<?php

namespace Datalogix\Guardian\Tests\Feature\Security;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'users']);

    $this->withFortresses(fn (): array => [
        Fortress::make()->basic(),
        Fortress::make()->admin()->guard('admin'),
    ]);
});

beforeEach(function () {
    Route::middleware(['web', RequirePassword::class.':admin,60'])->get('/admin/settings', fn (): string => 'settings');
});

test('the confirmation expires after the timeout', function () {
    // Confirmations are kept and checked with time(), which travel() does not move: well within the timeout, as the
    // request may end a second later, and exactly at it, which no later second makes valid again.
    $this->actingAs($this->createUser(), 'admin');
    Guardian::getFortress('admin')->markPasswordConfirmed(at: time() - 50);

    $this->get('/admin/settings')->assertOk();

    Guardian::getFortress('admin')->markPasswordConfirmed(at: time() - 60);

    $this->get('/admin/settings')->assertRedirect(url('/admin/confirm-password'));
});

test('only the confirmation of the guard of the fortress counts', function () {
    $user = $this->createUser();
    // The default guard last: actingAs() makes its guard the default one, and keeps it when given none.
    $this->actingAs($user, 'admin')->actingAs($user, 'web');

    // What Laravel's password.confirm and a fortress of the default guard keep.
    Session::put('auth.password_confirmed_at', time());
    Guardian::getFortress('default')->markPasswordConfirmed();

    $this->get('/admin/settings')->assertRedirect(url('/admin/confirm-password'));

    Guardian::getFortress('admin')->markPasswordConfirmed();

    $this->get('/admin/settings')->assertOk();
});
