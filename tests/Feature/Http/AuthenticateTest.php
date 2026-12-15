<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

test('users without fortress access are forbidden', function () {
    $this->actingAs($this->createUser(['can_access' => false]))->get('/confirm-password')->assertForbidden();
});
