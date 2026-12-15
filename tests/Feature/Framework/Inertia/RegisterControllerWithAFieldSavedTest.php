<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Concerns\BuildsRegisterPayload;
use Illuminate\Database\Eloquent\Model;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(BuildsRegisterPayload::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->inertia()->product()->default()
        ->registrationField('newsletter', ['accepted'], save: fn (Model $user) => cache(['newsletter' => $user->email]))]);
});

test('the fields of the fortress are sent to be saved', function () {
    $this->inertiaPost('/register', $this->registerPayload(['fields' => ['newsletter' => true]]))->assertRedirect(Guardian::getEmailVerificationPromptUrl());

    expect(cache('newsletter'))->toBe('new@example.com');
    $this->assertAuthenticated();
});
