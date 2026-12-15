<?php

namespace Datalogix\Guardian\Tests\Feature\Auth;

use Datalogix\Guardian\Events\ForgettingUserData;
use Illuminate\Support\Facades\Event;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('guardian.forget_deleted_users', false);
});

it('forgets no deleted user when the config turns it off', function () {
    Event::fake([ForgettingUserData::class]);

    $this->createUser()->delete();

    Event::assertNotDispatched(ForgettingUserData::class);
});
