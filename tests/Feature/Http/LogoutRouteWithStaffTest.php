<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.guards.staff', ['driver' => 'session', 'provider' => 'users']);

    $this->withFortresses(fn (): array => [Fortress::make()->basic(), Fortress::make()->admin()->guard('staff')]);
});

test('a guest here stays logged in to another fortress', function () {
    $user = $this->createUser();
    $this->actingAs($user, 'staff');

    $this->get(Guardian::getFortress('default')->getLogoutFeature()->getUrl())->assertRedirect(Guardian::getFortress('default')->getLoginUrl());

    $this->assertAuthenticatedAs($user, 'staff');
});
