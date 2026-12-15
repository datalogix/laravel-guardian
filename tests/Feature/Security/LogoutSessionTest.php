<?php

namespace Datalogix\Guardian\Tests\Feature\Security;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\Steps\AcceptTermsStep;
use Datalogix\Guardian\Tests\Concerns\PlantsSessionId;
use Illuminate\Support\Facades\Session;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->authenticationStep('terms', AcceptTermsStep::class)]);
});

uses(PlantsSessionId::class);

test('logging out invalidates the session', function () {
    $this->actingAs($this->createUser());
    Guardian::markPasswordConfirmed();
    $id = $this->plantSessionId();

    $response = $this->get(Guardian::getLogoutFeature()->getUrl());

    $response->assertRedirect(url('/login'));
    $this->assertGuest();
    expect(Guardian::passwordWasRecentlyConfirmed())->toBeFalse();
    expect($response->getCookie(config('session.cookie'))->getValue())->not->toBe($id);
});

test('logging out forgets a pending authentication step', function () {
    $user = $this->createUser(['name' => 'Needs Terms']);
    app(Login::class)(['identifier' => $user->email, 'password' => 'password']);
    $step = Guardian::getDefaultFortress()->getAuthenticationStep('terms');
    expect($step->hasPendingState())->toBeTrue();
    $id = $this->plantSessionId();

    $response = $this->get(Guardian::getLogoutFeature()->getUrl());

    $response->assertRedirect(url('/login'));
    expect($step->hasPendingState())->toBeFalse();
    expect(Session::has('guardian.default.pending-login'))->toBeFalse();
    expect($response->getCookie(config('session.cookie'))->getValue())->not->toBe($id);
});
