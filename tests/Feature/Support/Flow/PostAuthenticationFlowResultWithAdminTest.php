<?php

namespace Datalogix\Guardian\Tests\Feature\Support\Flow;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Responses\LoginResponse;
use Datalogix\Guardian\Support\Flow\LoginAttempt;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Datalogix\Guardian\Testing\Fixtures\Steps\AcceptTermsResponse;
use Datalogix\Guardian\Testing\Fixtures\Steps\AcceptTermsStep;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.guards.staff', ['driver' => 'session', 'provider' => 'users']);

    $this->withFortresses(fn (): array => [
        Fortress::make()->basic(),
        Fortress::make()->admin()->guard('staff')->authenticationStep('terms', AcceptTermsStep::class),
    ]);
});

test('the response of a pending step comes from the fortress the login waits in, not the one of the request', function () {
    $user = $this->createUser(['name' => 'Needs Terms']);

    $result = app(PostAuthenticationFlow::class)->handle(new LoginAttempt($user), fortress: Guardian::getFortress('admin'));

    expect(Guardian::getCurrentOrDefaultFortress()->hasAuthenticationStep('terms'))->toBeFalse();
    expect($result->isPending('terms'))->toBeTrue();
    expect($result->toResponse(LoginResponse::class))->toBeInstanceOf(AcceptTermsResponse::class);
});
