<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Support\Routing\GuestRedirect;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Symfony\Component\Routing\Exception\RouteNotFoundException;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->login(false)]);
});

beforeEach(function () {
    // As in a request: Laravel sets its default destination when the HTTP kernel is
    // made, before the application's and before Guardian wraps them.
    $this->app->make(HttpKernel::class);
});

test('without a login page the missing route still fails', function () {
    expect(fn (): ?string => (new GuestRedirect(fn (): string => route('login')))(Request::create('/dashboard')))
        ->toThrow(RouteNotFoundException::class);
});
