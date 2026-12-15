<?php

namespace Datalogix\Guardian\Tests\Feature\Auth;

use Datalogix\Guardian\Events\ForgettingUserData;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\BareGuard;
use Illuminate\Support\Facades\Event;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['auth']->extend('bare', fn (): BareGuard => new BareGuard);
    $app['config']->set('auth.guards.bare', ['driver' => 'bare']);

    $this->withFortresses(fn (): array => [Fortress::make()->basic(), Fortress::make()->id('bare')->path('bare')->guard('bare')]);
});

it('forgets a deleted user though a fortress has no user model', function () {
    Event::fake([ForgettingUserData::class]);
    $user = $this->createUser();

    $user->delete();

    Event::assertDispatched(ForgettingUserData::class, fn (ForgettingUserData $event): bool => $event->user->is($user) && ! $event->secretsOnly);
});
