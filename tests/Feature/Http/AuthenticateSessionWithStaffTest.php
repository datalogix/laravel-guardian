<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Exceptions\GuardConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.guards.staff', ['driver' => 'session', 'provider' => 'users']);

    $this->withFortresses(fn (): array => [Fortress::make()->basic(), Fortress::make()->admin()->guard('staff')]);
});

test('a route naming a fortress of another guard fails', function (bool $loggedIn) {
    Route::middleware(['web', Guardian::getFortress('admin')->getAuthenticateSessionMiddleware()])->get('reports', fn (): string => 'reports');

    if ($loggedIn) {
        $this->actingAs($this->createUser());
    }

    $this->withoutExceptionHandling();

    expect(fn () => $this->get('/reports'))
        ->toThrow(GuardConfigurationException::class, GuardConfigurationException::sessionsOfAnotherGuard('admin', 'staff', 'web')->getMessage());
})->with([
    'for a user of the default guard' => [true],
    'for guests too' => [false],
]);

test('a route of another guard without a fortress fails too', function () {
    Route::middleware(['web', 'auth:staff', AuthenticateSession::class])->get('reports', fn (): string => 'reports');
    $this->actingAs($this->createUser(), 'staff');
    $this->withoutExceptionHandling();

    expect(fn () => $this->get('/reports'))
        ->toThrow(GuardConfigurationException::class, GuardConfigurationException::sessionsOfAnotherGuard('default', 'web', 'staff')->getMessage());
});
