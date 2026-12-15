<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Steps\AcceptTermsStep;
use Datalogix\Guardian\Tests\Concerns\BuildsRegisterPayload;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(BuildsRegisterPayload::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->inertia()->product()->default()->authenticationStep('terms', AcceptTermsStep::class)]);
});

test('a login with a pending step goes on to the step', function () {
    $user = $this->createUser(['name' => 'Needs Terms']);

    $this->inertiaPost('/login', ['identifier' => $user->email, 'password' => 'password'])
        ->assertRedirect(url('/terms'));

    $this->assertGuest();
});

test('a registration with a pending step goes on to the step', function () {
    $this->inertiaPost('/register', $this->registerPayload(['name' => 'Needs Terms']))
        ->assertRedirect(url('/terms'));

    $this->assertGuest();
});
