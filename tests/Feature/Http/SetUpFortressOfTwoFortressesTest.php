<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Events\ServingGuardian;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Support\Facades\Event;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic(),
        Fortress::make()->admin(),
    ]);
});

test('a route of a fortress makes it the current one', function () {
    $current = null;
    Event::listen(ServingGuardian::class, function () use (&$current): void {
        $current = Guardian::getId();
    });

    $this->get(Guardian::getFortress('admin')->getLoginUrl())->assertOk();

    expect($current)->toBe('admin');
});
