<?php

namespace Datalogix\Guardian\Tests\Tallkit;

use Datalogix\Guardian\Fortress;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()->emailVerification(isRequired: false)->logout(false)]);
});

test('the email verification prompt without logout', function () {
    $this->actingAs($this->createUser(['email_verified_at' => null]));

    $this->get('/email-verification/prompt')->assertOk()->assertDontSee(__('Log out'));
});
