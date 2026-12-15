<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Http\Responses\LoginResponse;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->homeUrl('/dashboard')]);
});

test('logging in goes to the home of the fortress', function () {
    $this->actingAs($this->createUser());

    $response = (new LoginResponse)->toResponse(request());

    expect($response->getTargetUrl())->toBe('http://localhost/dashboard');
});

test('the page asked for before logging in still comes first', function () {
    $this->actingAs($this->createUser());
    session()->put('url.intended', 'http://localhost/reports');

    $response = (new LoginResponse)->toResponse(request());

    expect($response->getTargetUrl())->toBe('http://localhost/reports');
});
