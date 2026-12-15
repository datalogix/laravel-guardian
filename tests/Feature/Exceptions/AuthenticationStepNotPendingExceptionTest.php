<?php

namespace Datalogix\Guardian\Tests\Feature\Exceptions;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Exceptions\AuthenticationStepNotPendingException;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Datalogix\Guardian\Testing\Fixtures\Steps\AcceptTermsStep;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;

function startLoginWaitingOnTerms(): void
{
    Guardian::getDefaultFortress()->authenticationStep('terms', AcceptTermsStep::class);
    $user = test()->createUser(['name' => 'Needs Terms']);

    app(Login::class)(['identifier' => $user->email, 'password' => 'password']);
}

it('forgets the login and sends the user back to login', function () {
    startLoginWaitingOnTerms();
    expect(app(PostAuthenticationFlow::class)->findPendingLogin(Guardian::getDefaultFortress()))->not->toBeNull();

    $response = AuthenticationStepNotPendingException::forStep('default', 'terms')->render();

    expect($response->getTargetUrl())->toBe(Guardian::getDefaultFortress()->getLoginUrl());
    expect(app(PostAuthenticationFlow::class)->findPendingLogin(Guardian::getDefaultFortress()))->toBeNull();
    expect(Session::has('guardian.default.terms.user'))->toBeFalse();
});

it('redirects instead of failing when escaping a page', function () {
    Route::get('/terms', fn (): never => throw AuthenticationStepNotPendingException::forStep('default', 'terms'));

    $this->get('/terms')->assertRedirect(Guardian::getDefaultFortress()->getLoginUrl());
});
