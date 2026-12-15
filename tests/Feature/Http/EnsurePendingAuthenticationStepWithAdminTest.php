<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Middleware\EnsurePendingAuthenticationStep;
use Datalogix\Guardian\Support\Flow\LoginAttempt;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Datalogix\Guardian\Testing\Fixtures\Steps\AcceptTermsStep;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()->authenticationStep('terms', AcceptTermsStep::class),
        Fortress::make()->admin()->authenticationStep('terms', AcceptTermsStep::class),
    ]);
});

test('a step its user can no longer complete forgets the login of its own fortress only', function () {
    $flow = app(PostAuthenticationFlow::class);
    $admin = Guardian::getFortress('admin');
    $user = $this->createUser(['name' => 'Needs Terms']);
    $flow->handle(new LoginAttempt($user), fortress: Guardian::getDefaultFortress());
    $flow->handle(new LoginAttempt($user), fortress: $admin);
    $user->delete();
    Guardian::setCurrentFortress($admin);

    $middleware = new class extends EnsurePendingAuthenticationStep
    {
        protected function stepName(): string
        {
            return 'terms';
        }
    };
    $response = $middleware->handle(Request::create('/admin/terms'), fn (): Response => new Response('page'));

    expect($response->headers->get('Location'))->toBe($admin->getLoginUrl())
        ->and($flow->findPendingLogin($admin))->toBeNull()
        ->and($flow->findPendingLogin(Guardian::getDefaultFortress()))->not->toBeNull();
});
