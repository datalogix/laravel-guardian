<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Flow\LoginAttempt;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Datalogix\Guardian\Testing\Fixtures\Steps\AcceptTermsStep;
use Illuminate\Support\Facades\Session;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()->authenticationStep('terms', AcceptTermsStep::class),
        Fortress::make()->basic('members')->path('members')->authenticationStep('terms', AcceptTermsStep::class),
    ]);
});

test('a step completes the login of its own fortress whatever the current one', function () {
    $members = app(FortressRegistry::class)->get('members');
    $user = $this->createUser(['name' => 'Needs Terms']);
    $flow = app(PostAuthenticationFlow::class);

    $flow->handle(new LoginAttempt($user));
    $flow->handle(new LoginAttempt($user), fortress: $members);

    expect($flow->complete('terms', $user, fortress: $members)->isAuthenticated())->toBeTrue();
    expect($flow->findPendingLogin($members))->toBeNull();
    expect($flow->findPendingLogin(Guardian::getDefaultFortress())['step'])->toBe('terms');
});

test('abandoning the login of a fortress leaves the others', function () {
    $members = app(FortressRegistry::class)->get('members');
    $user = $this->createUser(['name' => 'Needs Terms']);
    $flow = app(PostAuthenticationFlow::class);

    $flow->handle(new LoginAttempt($user));
    $flow->handle(new LoginAttempt($user), fortress: $members);
    $flow->abandon($members);

    expect($flow->findPendingLogin($members))->toBeNull();
    expect(Session::has('guardian.members.terms.user'))->toBeFalse();
    expect($flow->findPendingLogin(Guardian::getDefaultFortress()))->not->toBeNull();
    expect(Session::has('guardian.default.terms.user'))->toBeTrue();
});
