<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire\Pages;

use Datalogix\Guardian\Actions\Register as RegisterAction;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Datalogix\Guardian\Tests\Concerns\FillsInRegistration;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

uses(FillsInRegistration::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()]);
});

test('submit creates a user', function () {
    $this->filledInRegistration()
        ->call('submit');

    $this->assertDatabaseHas('users', ['email' => 'new@example.com']);
    expect(Guardian::isAuthenticated())->toBeTrue();
});

test('submit sends an unverified user to the verification prompt', function () {
    $this->filledInRegistration()
        ->call('submit')
        ->assertRedirect(Guardian::getEmailVerificationPromptUrl());
});

test('submit validates with the rules of the action the application bound', function () {
    $this->app->bind(RegisterAction::class, fn ($app): RegisterAction => new class($app->make(PostAuthenticationFlow::class)) extends RegisterAction
    {
        public static function rules(): array
        {
            return [...parent::rules(), 'name' => ['required', 'string', 'max:3']];
        }
    });

    $this->filledInRegistration()
        ->call('submit')
        ->assertHasErrors('name');

    $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
});
