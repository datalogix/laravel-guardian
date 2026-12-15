<?php

namespace Datalogix\Guardian\Tests\Tallkit;

use Datalogix\Guardian\Fortress;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->id('default')->default()->login(false)->passwordReset()->registration()->emailVerification(isRequired: false)]);
});

test('forgot password without the link to login', function () {
    $this->get('/forgot-password')->assertOk()->assertDontSee(__('Remembered your password?'));
});

test('register without the link to login', function () {
    $this->get('/register')->assertOk()->assertDontSee(__('Already have an account?'));
});
