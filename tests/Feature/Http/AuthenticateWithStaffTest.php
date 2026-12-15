<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.guards.staff', ['driver' => 'session', 'provider' => 'users']);

    $this->withFortresses(fn (): array => [
        Fortress::make()->basic(),
        Fortress::make()->admin()->guard('staff')->authenticatedRoutes('whoami', function (): void {
            Route::get('/whoami', fn (): string => (string) request()->user()?->getAuthIdentifier())->name('whoami');
        }),
    ]);
});

test('an authenticated page reads the user of the guard of its fortress', function () {
    $user = $this->createUser();
    $this->actingAs($user, 'staff');
    // actingAs() already makes it the guard of the request: a real request starts on the default one.
    Auth::shouldUse('web');

    $this->get(url('/admin/whoami'))->assertOk()->assertSeeText((string) $user->getKey());
});

test('a guest is told the guard of the fortress', function () {
    $this->withoutExceptionHandling();

    expect(fn () => $this->get(url('/admin/whoami')))
        ->toThrow(fn (AuthenticationException $exception) => expect($exception->guards())->toBe(['staff']));
});
