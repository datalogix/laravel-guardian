<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Concerns\FakesRunningInConsole;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(FakesRunningInConsole::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->domains(['app.example.com', 'www.example.com'])]);
});

test('a queue worker builds the links of the first domain', function () {
    // A worker renders the e-mails, with no request to take the domain from.
    $this->runningInConsole(true);

    expect(Guardian::getResetPasswordUrl('token', $this->createUser()))->toStartWith('http://app.example.com/');
});
