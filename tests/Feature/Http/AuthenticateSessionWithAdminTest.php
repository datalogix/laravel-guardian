<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;

// Same guard: only the fortress given to the middleware tells whose session checks run.

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic(),
        Fortress::make()->admin()
            ->sessionCheck('name', fn ($user): bool => $user->name !== 'Blocked'),
    ]);
});

/**
 * A route of the application, outside any fortress, checked as one of the admin fortress.
 */
function applicationRoute(): string
{
    Route::middleware(['web', Guardian::getFortress('admin')->getAuthenticateSessionMiddleware()])
        ->get('dashboard', fn (): ?string => Guardian::getCurrentFortress()?->getId());

    return '/dashboard';
}

test('a route of the application runs the checks of the fortress it names', function () {
    $route = applicationRoute();
    $previous = Guardian::getCurrentFortress();
    $this->actingAs($this->createUser(['name' => 'Ana']));

    $this->get($route)->assertOk()->assertSee('admin');
    expect(Guardian::getCurrentFortress())->toBe($previous);
});

test('a route of the application logs out a session the check of the fortress it names refuses', function () {
    $route = applicationRoute();
    $this->actingAs($this->createUser(['name' => 'Blocked']));

    $this->get($route)->assertRedirect(Guardian::getFortress('admin')->getLoginFeature()->getUrl());
    $this->assertGuest();
});

test('a guest passes through', function () {
    $this->get(applicationRoute())->assertOk();
});
