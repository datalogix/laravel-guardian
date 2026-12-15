<?php

namespace Datalogix\Guardian\Tests\Feature\Exceptions;

use Datalogix\Guardian\Exceptions\AuthenticationStepNotPendingException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic(), Fortress::make()->admin()]);
});

it('sends the user back to the login of its own fortress', function () {
    $response = AuthenticationStepNotPendingException::forStep('admin', 'terms')->render();

    expect($response->getTargetUrl())->toBe(Guardian::getFortress('admin')->getLoginUrl());
    expect($response->getTargetUrl())->not->toBe(Guardian::getDefaultFortress()->getLoginUrl());
});
