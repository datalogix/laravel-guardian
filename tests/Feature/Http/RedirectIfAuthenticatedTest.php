<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Guardian;

test('users without fortress access can view the login page to switch accounts', function () {
    $this->actingAs($this->createUser(['can_access' => false]))->get('/login')->assertOk();
});

test('authenticated users are redirected away from the login page', function () {
    $this->actingAs($this->createUser())->get('/login')->assertRedirect(Guardian::getHomeUrl());
});
