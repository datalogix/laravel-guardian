<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire\Pages;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Livewire\Pages\Login;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\Steps\AcceptTermsStep;
use Datalogix\Guardian\Tests\Concerns\FillsInRegistration;
use Livewire\Livewire;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

uses(FillsInRegistration::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()->authenticationStep('terms', AcceptTermsStep::class)]);
});

test('a login with a pending step goes on to the step', function () {
    $user = $this->createUser(['name' => 'Needs Terms']);

    Livewire::test(Login::class)
        ->set('identifier', $user->email)
        ->set('password', 'password')
        ->call('submit')
        ->assertRedirect(url('/terms'));

    expect(Guardian::isAuthenticated())->toBeFalse();
});

test('a registration with a pending step goes on to the step', function () {
    $this->filledInRegistration()
        ->set('name', 'Needs Terms')
        ->call('submit')
        ->assertRedirect(url('/terms'));
});
