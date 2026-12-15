<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Illuminate\Contracts\Support\Responsable;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->logout(response: fn (): Responsable => new class implements Responsable
    {
        public function toResponse($request)
        {
            return redirect('/bye');
        }
    })]);
});

test('a response closure may return an instance', function () {
    $this->actingAs($this->createUser())->get('/logout')->assertRedirect('/bye');
});
