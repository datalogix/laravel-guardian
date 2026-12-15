<?php

namespace Datalogix\Guardian\Tests\Feature\Security;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Concerns\MakesInertiaRequests;
use Datalogix\Guardian\Testing\Fixtures\Steps\AcceptTermsStep;
use Datalogix\Guardian\Tests\Concerns\PlantsSessionId;
use Illuminate\Testing\TestResponse;

use function Orchestra\Testbench\Pest\defineEnvironment;

// A session id an attacker planted before the login must not be the one of the logged-in user.

pest()->group('inertia');

uses(MakesInertiaRequests::class, PlantsSessionId::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->inertia()->basic()->authenticationStep('terms', AcceptTermsStep::class)]);
});

function sessionIdOf(TestResponse $response): string
{
    return $response->getCookie(config('session.cookie'))->getValue();
}

test('a failed login keeps the session id', function () {
    $user = $this->createUser();
    $planted = $this->plantSessionId(inTheSession: false);

    $response = $this->inertiaPost('/login', ['identifier' => $user->email, 'password' => 'wrong']);

    $this->assertGuest();
    expect(sessionIdOf($response))->toBe($planted);
});

test('starting an authentication step gets a new session id', function () {
    $user = $this->createUser(['name' => 'Needs Terms']);
    $planted = $this->plantSessionId(inTheSession: false);

    $response = $this->inertiaPost('/login', ['identifier' => $user->email, 'password' => 'password']);

    $response->assertRedirect(url('/terms'));
    $this->assertGuest();
    expect(session('guardian.default.pending-login.step'))->toBe('terms');
    expect(sessionIdOf($response))->not->toBe($planted);
});
