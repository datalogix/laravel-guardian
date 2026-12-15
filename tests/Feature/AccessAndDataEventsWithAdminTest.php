<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Events\RevokingAccess;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Support\Facades\Event;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic(), Fortress::make()->admin()]);
});

test('logging out everywhere is told by the fortress doing it', function () {
    Event::fake([RevokingAccess::class]);
    $admin = Guardian::getFortress('admin');
    $user = $this->createUser();

    $admin->logoutEverywhere($user);

    Event::assertDispatched(RevokingAccess::class, fn (RevokingAccess $event): bool => $event->fortress === $admin && $event->everywhere);
});
