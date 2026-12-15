<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Contracts\AuthenticationStep;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Middleware\EnsurePendingAuthenticationStep;
use Datalogix\Guardian\Support\Flow\LoginAttempt;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Datalogix\Guardian\Testing\Fixtures\Steps\AcceptTermsStep;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

function pendingStep(bool $pending, bool $valid, ?Authenticatable $user = null): AuthenticationStep
{
    return new class($pending, $valid, $user) implements AuthenticationStep
    {
        public bool $cleared = false;

        public bool $authorized = false;

        public ?Authenticatable $authorizedUser = null;

        public int $resolved = 0;

        public function __construct(protected bool $pending, protected bool $valid, protected ?Authenticatable $user) {}

        public function isRequired(LoginAttempt $login): bool
        {
            return true;
        }

        public function start(LoginAttempt $login): void {}

        public function getResponse(): string
        {
            return '';
        }

        public function hasPendingState(): bool
        {
            return $this->pending;
        }

        public function resolveUser(): ?Authenticatable
        {
            $this->resolved++;

            return $this->user;
        }

        public function canBeCompletedBy(?Authenticatable $user): bool
        {
            return $this->valid;
        }

        public function clear(): void
        {
            $this->cleared = true;
        }

        public function authorize(?Authenticatable $user): void
        {
            $this->authorized = true;
            $this->authorizedUser = $user;
        }
    };
}

function handleThePageOf(AuthenticationStep $step): SymfonyResponse
{
    Guardian::getDefaultFortress()->authenticationStep('pending', $step);

    $middleware = new class extends EnsurePendingAuthenticationStep
    {
        protected function stepName(): string
        {
            return 'pending';
        }
    };

    return $middleware->handle(Request::create('/two-factor-challenge'), fn (): Response => new Response('page'));
}

test('without a pending step the user goes back to login', function () {
    $step = pendingStep(pending: false, valid: true);

    $response = handleThePageOf($step);

    expect($response->headers->get('Location'))->toBe(url('/login'))
        ->and($step->authorized)->toBeFalse();
});

test('an invalid step forgets the whole login and the user goes back to login', function () {
    Guardian::getDefaultFortress()->authenticationStep('pending', $step = pendingStep(pending: true, valid: false));
    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($this->createUser()));
    expect(app(PostAuthenticationFlow::class)->findPendingLogin(Guardian::getDefaultFortress()))->not->toBeNull();

    $response = handleThePageOf($step);

    expect($response->headers->get('Location'))->toBe(url('/login'))
        ->and($step->cleared)->toBeTrue()
        ->and($step->authorized)->toBeFalse()
        ->and(app(PostAuthenticationFlow::class)->findPendingLogin(Guardian::getDefaultFortress()))->toBeNull();
});

test('a pending step lets its user through', function () {
    $step = pendingStep(pending: true, valid: true, user: $user = $this->createUser());

    $response = handleThePageOf($step);

    expect($response->getContent())->toBe('page')
        ->and($step->authorizedUser)->toBe($user)
        ->and($step->cleared)->toBeFalse();
});

test('the user of the step is resolved once per request', function () {
    $step = pendingStep(pending: true, valid: true, user: $this->createUser());

    handleThePageOf($step);

    expect($step->resolved)->toBe(1);
});

test('a login waiting too long is forgotten and the user goes back to login', function () {
    $this->freezeTime();
    $step = new AcceptTermsStep(Guardian::getDefaultFortress());
    Guardian::getDefaultFortress()->authenticationStep('pending', $step);
    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($this->createUser(['name' => 'Needs Terms'])));
    $this->travel(901)->seconds();

    $response = handleThePageOf($step);

    expect($response->headers->get('Location'))->toBe(url('/login'))
        ->and($step->hasPendingState())->toBeFalse()
        ->and(Session::has('guardian.default.pending-login'))->toBeFalse();
});

test('a login waiting too long clears a step keeping its own state', function () {
    $this->freezeTime();
    $step = pendingStep(pending: true, valid: true, user: $user = $this->createUser());
    Guardian::getDefaultFortress()->authenticationStep('pending', $step);
    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($user));
    $this->travel(Guardian::getDefaultFortress()->getLoginSettings()->authenticationStepTimeoutSeconds + 1)->seconds();

    handleThePageOf($step);

    expect($step->cleared)->toBeTrue();
});
