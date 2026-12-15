<?php

namespace Datalogix\Guardian\Tests\Feature\Support\Flow;

use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Responses\LoginResponse;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlowResult;
use Datalogix\Guardian\Testing\Fixtures\Steps\AcceptTermsResponse;
use Datalogix\Guardian\Testing\Fixtures\Steps\AcceptTermsStep;

test('the response is the given one once logged in, or the one of the pending step', function () {
    Guardian::getDefaultFortress()->authenticationStep('terms', AcceptTermsStep::class);

    expect(PostAuthenticationFlowResult::authenticated()->toResponse(LoginResponse::class))->toBeInstanceOf(LoginResponse::class);
    expect(PostAuthenticationFlowResult::pending('terms')->toResponse(LoginResponse::class))->toBeInstanceOf(AcceptTermsResponse::class);
});

test('a responsable instance is kept', function () {
    $response = new LoginResponse;

    expect(PostAuthenticationFlowResult::authenticated()->toResponse($response))->toBe($response);
});
