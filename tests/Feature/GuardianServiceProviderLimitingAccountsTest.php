<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Events\PasswordChanged;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Listeners\ClearAccountLoginFailures;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Event;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.guards.staff', ['driver' => 'session', 'provider' => 'users']);

    // Any fortress: not only the first one.
    $this->withFortresses(fn (): array => [Fortress::make()->basic(), Fortress::make()->admin()->guard('staff')->login(maxAttemptsPerAccount: 5)]);
});

test('password changes clear the failures while a fortress limits accounts', function () {
    expect(Event::getRawListeners()[PasswordReset::class] ?? [])->toContain(ClearAccountLoginFailures::class);
    expect(Event::getRawListeners()[PasswordChanged::class] ?? [])->toContain(ClearAccountLoginFailures::class);
});
