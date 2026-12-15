<?php

namespace Datalogix\Guardian\Tests\Feature\Exceptions;

use Datalogix\Guardian\Exceptions\AuthenticationStepNotPendingException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->login(false)]);
});

it('sends the user home when the fortress has no login page', function () {
    expect(Guardian::getDefaultFortress()->getLoginUrl())->toBeNull();

    $response = AuthenticationStepNotPendingException::forStep('default', 'terms')->render();

    expect($response->getTargetUrl())->toBe(Guardian::getDefaultFortress()->getHomeUrl());
});
