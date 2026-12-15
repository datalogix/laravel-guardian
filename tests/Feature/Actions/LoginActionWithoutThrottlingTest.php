<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Exceptions\LoginException;
use Datalogix\Guardian\Fortress;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->login(maxAttempts: false)]);
});

test('neither the identifier nor the ip is limited when throttling is off', function () {
    for ($i = 0; $i < 60; $i++) {
        expect(fn () => app(Login::class)(['identifier' => $i % 2 ? 'same@example.com' : "other{$i}@example.com", 'password' => 'wrong']))
            ->toThrow(LoginException::class, LoginException::invalid()->getMessage());
    }
});
