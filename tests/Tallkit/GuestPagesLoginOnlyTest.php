<?php

namespace Datalogix\Guardian\Tests\Tallkit;

use Datalogix\Guardian\Fortress;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->id('default')->default()->login()]);
});

test('login without the links of disabled features', function () {
    $this->get('/login')->assertOk()
        ->assertDontSee(__('Forgot your password?'))
        ->assertDontSee(__("Don't have an account?"));
});
