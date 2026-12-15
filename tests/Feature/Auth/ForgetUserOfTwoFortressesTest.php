<?php

namespace Datalogix\Guardian\Tests\Feature\Auth;

use Datalogix\Guardian\Events\ForgettingUserData;
use Datalogix\Guardian\Fortress;
use Illuminate\Support\Facades\Event;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic(), Fortress::make()->admin()]);
});

it('forgets a user of two fortresses once', function () {
    Event::fake([ForgettingUserData::class]);

    $this->createUser()->delete();

    Event::assertDispatchedTimes(ForgettingUserData::class, 1);
});
