<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Actions\Login as LoginAction;
use Datalogix\Guardian\Contracts\AuthenticationStep;
use Datalogix\Guardian\Events\LoggedIn;
use Datalogix\Guardian\Exceptions\AuthenticationStepConfigurationException;
use Datalogix\Guardian\Exceptions\AuthenticationStepNotPendingException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Responses\LoginResponse;
use Datalogix\Guardian\Support\Flow\LoginAttempt;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlowResult;
use Datalogix\Guardian\Testing\Fixtures\Admin;
use Datalogix\Guardian\Testing\Fixtures\Steps\AcceptTermsResponse;
use Datalogix\Guardian\Testing\Fixtures\Steps\AcceptTermsStep;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Session;
use LogicException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;

function alwaysRequiredStep(): AcceptTermsStep
{
    return new class(Guardian::getDefaultFortress()) extends AcceptTermsStep
    {
        public function isRequired(LoginAttempt $login): bool
        {
            return true;
        }
    };
}

test('the core has no steps of its own', function () {
    expect(Fortress::make()->id('app')->getAuthenticationSteps())->toBe([]);
});

test('a step is placed before or after another', function () {
    $fortress = Fortress::make()->id('app')
        ->authenticationStep('plan', AcceptTermsStep::class)
        ->authenticationStep('terms', AcceptTermsStep::class, before: 'plan')
        ->authenticationStep('welcome', AcceptTermsStep::class, after: 'plan')
        ->authenticationStep('intro', AcceptTermsStep::class, before: 'terms');

    expect(array_keys($fortress->getAuthenticationSteps()))->toBe(['intro', 'terms', 'plan', 'welcome']);
});

test('a step of the same name is replaced where it is', function () {
    $replacement = new AcceptTermsStep(Fortress::make()->id('other'));
    $fortress = Fortress::make()->id('app')
        ->authenticationStep('plan', AcceptTermsStep::class)
        ->authenticationStep('welcome', AcceptTermsStep::class)
        ->authenticationStep('plan', $replacement);

    expect(array_keys($fortress->getAuthenticationSteps()))->toBe(['plan', 'welcome']);
    expect($fortress->getAuthenticationStep('plan'))->toBe($replacement);
});

test('a step given as a class is made once per request', function () {
    $fortress = Fortress::make()->id('app')->authenticationStep('terms', AcceptTermsStep::class);
    $step = $fortress->getAuthenticationStep('terms');

    expect($fortress->getAuthenticationStep('terms'))->toBe($step);

    $this->app->forgetScopedInstances();

    expect($fortress->getAuthenticationStep('terms'))->not->toBe($step);
});

test('a step given as an instance is kept across requests', function () {
    $step = new AcceptTermsStep($fortress = Fortress::make()->id('app'));
    $fortress->authenticationStep('terms', $step);

    $this->app->forgetScopedInstances();

    expect($fortress->getAuthenticationStep('terms'))->toBe($step);
});

test('a step replaced by another class is made again', function () {
    $fortress = Fortress::make()->id('app')->authenticationStep('terms', AcceptTermsStep::class);
    $step = $fortress->getAuthenticationStep('terms');

    $other = (new class($fortress) extends AcceptTermsStep {})::class;
    $fortress->authenticationStep('terms', $other);

    expect($fortress->getAuthenticationStep('terms'))->toBeInstanceOf($other);
    expect($fortress->getAuthenticationStep('terms'))->not->toBe($step);
});

test('a step is removed', function () {
    $fortress = Fortress::make()->id('app')
        ->authenticationStep('plan', AcceptTermsStep::class)
        ->authenticationStep('terms', AcceptTermsStep::class)
        ->withoutAuthenticationStep('plan');

    expect($fortress->hasAuthenticationStep('plan'))->toBeFalse();
    expect($fortress->hasAuthenticationStep('terms'))->toBeTrue();
});

test('a step cannot be placed next to itself', function () {
    expect(fn (): Fortress => Fortress::make()->id('app')->authenticationStep('terms', AcceptTermsStep::class)->authenticationStep('terms', AcceptTermsStep::class, before: 'terms'))
        ->toThrow(LogicException::class, '[terms] cannot be placed next to itself.');
});

test('placing a step next to an unknown one fails', function () {
    expect(fn (): Fortress => Fortress::make()->id('app')->authenticationStep('terms', AcceptTermsStep::class, before: 'missing'))
        ->toThrow(AuthenticationStepConfigurationException::class, AuthenticationStepConfigurationException::unknownPosition('app', 'terms', 'missing')->getMessage());
});

test('the error names no id before the fortress has one', function () {
    expect(fn (): Fortress => Fortress::make()->authenticationStep('terms', AcceptTermsStep::class, before: 'missing'))
        ->toThrow(AuthenticationStepConfigurationException::class, AuthenticationStepConfigurationException::unknownPosition('(no id yet)', 'terms', 'missing')->getMessage());
});

test('an unknown step fails', function () {
    expect(fn (): AuthenticationStep => Fortress::make()->id('app')->getAuthenticationStep('missing'))
        ->toThrow(AuthenticationStepConfigurationException::class, AuthenticationStepConfigurationException::unknown('app', 'missing')->getMessage());
});

test('a required step stops logging in and sends to its page', function () {
    Guardian::getDefaultFortress()->authenticationStep('terms', AcceptTermsStep::class);
    $user = $this->createUser(['name' => 'Needs Terms']);

    $result = app(LoginAction::class)(['identifier' => $user->email, 'password' => 'password']);

    expect($result)->toEqual(PostAuthenticationFlowResult::pending('terms'));
    expect($result->isPending('terms'))->toBeTrue();
    expect($result->isPending('other'))->toBeFalse();
    expect($result->isAuthenticated())->toBeFalse();
    expect(Guardian::isAuthenticated())->toBeFalse();
    expect(Session::get('guardian.default.terms.user'))->toBe($user->getKey());
    expect($result->toResponse(LoginResponse::class))->toBeInstanceOf(AcceptTermsResponse::class);
});

test('remember me and a new session id are carried to the end of the steps', function () {
    Guardian::getDefaultFortress()->authenticationStep('terms', AcceptTermsStep::class);
    $user = $this->createUser(['name' => 'Needs Terms']);
    $flow = app(PostAuthenticationFlow::class);

    $flow->handle(new LoginAttempt($user, remember: true));
    $pendingId = Session::getId();
    $flow->complete('terms', $user);

    expect(Guardian::isAuthenticated())->toBeTrue();
    expect(Session::getId())->not->toBe($pendingId);
    expect(Cookie::queued(Guardian::auth()->getRecallerName()))->not->toBeNull();
});

test('a step not required lets the user in', function () {
    Guardian::getDefaultFortress()->authenticationStep('terms', AcceptTermsStep::class);
    $user = $this->createUser();

    $result = app(LoginAction::class)(['identifier' => $user->email, 'password' => 'password']);

    expect($result->isAuthenticated())->toBeTrue();
    expect($result->toResponse(LoginResponse::class))->toBeInstanceOf(LoginResponse::class);
});

test('the other steps are cleared when one starts', function () {
    $always = new class(Guardian::getDefaultFortress()) extends AcceptTermsStep
    {
        public function isRequired(LoginAttempt $login): bool
        {
            return true;
        }

        public function start(LoginAttempt $login): void {}

        public function clear(): void {}
    };

    Guardian::getDefaultFortress()
        ->authenticationStep('terms', AcceptTermsStep::class)
        ->authenticationStep('always', $always, before: 'terms');
    Session::put('guardian.default.terms.user', 'left by an earlier login');

    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($this->createUser()));

    expect(Session::has('guardian.default.terms.user'))->toBeFalse();
});

test('every step is cleared once logged in', function () {
    Guardian::getDefaultFortress()->authenticationStep('terms', AcceptTermsStep::class);
    Session::put('guardian.default.terms.user', 'left by an earlier login');

    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($this->createUser()));

    expect(Guardian::isAuthenticated())->toBeTrue();
    expect(Session::has('guardian.default.terms.user'))->toBeFalse();
});

test('the details given on logging in are kept through the steps, those of a step passed coming last', function () {
    $details = null;
    Guardian::getDefaultFortress()
        ->authenticationStep('terms', AcceptTermsStep::class)
        ->afterLogin('details', function (LoginAttempt $login) use (&$details): void {
            $details = $login->details;
        });
    $user = $this->createUser(['name' => 'Needs Terms']);
    $flow = app(PostAuthenticationFlow::class);

    $flow->handle(new LoginAttempt($user, details: ['passkey' => 'Laptop', 'terms' => 'pending']));
    $flow->complete('terms', $user, ['terms' => 'accepted']);

    expect($details)->toBe(['passkey' => 'Laptop', 'terms' => 'accepted']);
});

test('passing a step goes on with the next one required', function () {
    Guardian::getDefaultFortress()
        ->authenticationStep('terms', AcceptTermsStep::class)
        ->authenticationStep('second-factor', alwaysRequiredStep());
    $user = $this->createUser(['name' => 'Needs Terms']);
    $flow = app(PostAuthenticationFlow::class);

    expect($flow->handle(new LoginAttempt($user))->isPending('terms'))->toBeTrue();

    $result = $flow->complete('terms', $user, ['terms' => 'accepted']);

    expect($result->isPending('second-factor'))->toBeTrue();
    expect(Guardian::isAuthenticated())->toBeFalse();

    expect($flow->complete('second-factor', $user)->isAuthenticated())->toBeTrue();
    expect(Guardian::isAuthenticated())->toBeTrue();
});

test('a step passed does not run again', function () {
    Guardian::getDefaultFortress()
        ->authenticationStep('first', alwaysRequiredStep())
        ->authenticationStep('second', alwaysRequiredStep());
    $user = $this->createUser();
    $flow = app(PostAuthenticationFlow::class);

    $flow->handle(new LoginAttempt($user));
    $flow->complete('first', $user);

    expect(fn () => $flow->complete('first', $user))->toThrow(AuthenticationStepNotPendingException::class);
});

test('a step cannot be completed without a pending login', function () {
    Guardian::getDefaultFortress()->authenticationStep('terms', AcceptTermsStep::class);

    expect(fn () => app(PostAuthenticationFlow::class)->complete('terms', $this->createUser()))
        ->toThrow(AuthenticationStepNotPendingException::class, AuthenticationStepNotPendingException::forStep('default', 'terms')->getMessage());
});

test('a step cannot be completed for another user', function () {
    Guardian::getDefaultFortress()->authenticationStep('terms', AcceptTermsStep::class);
    $flow = app(PostAuthenticationFlow::class);
    $flow->handle(new LoginAttempt($this->createUser(['name' => 'Needs Terms'])));

    expect(fn () => $flow->complete('terms', $this->createUser()))->toThrow(AuthenticationStepNotPendingException::class);

    expect(Guardian::isAuthenticated())->toBeFalse();
});

test('a step removed while pending cannot be completed', function () {
    Guardian::getDefaultFortress()->authenticationStep('terms', AcceptTermsStep::class);
    $user = $this->createUser(['name' => 'Needs Terms']);
    $flow = app(PostAuthenticationFlow::class);
    $flow->handle(new LoginAttempt($user));

    Guardian::getDefaultFortress()->withoutAuthenticationStep('terms');

    expect(fn () => $flow->complete('terms', $user))
        ->toThrow(AuthenticationStepNotPendingException::class, AuthenticationStepNotPendingException::forStep('default', 'terms')->getMessage());
});

test('a step cannot be completed by a user blocked since logging in started', function () {
    Guardian::getDefaultFortress()->authenticationStep('terms', AcceptTermsStep::class);
    $user = $this->createUser(['name' => 'Needs Terms']);
    $flow = app(PostAuthenticationFlow::class);
    $flow->handle(new LoginAttempt($user));

    $user->forceFill(['can_access' => false])->save();

    expect(fn () => $flow->complete('terms', $user))
        ->toThrow(fn (HttpException $exception) => expect($exception->getStatusCode())->toBe(403));

    expect(Guardian::isAuthenticated())->toBeFalse();
    expect($flow->findPendingLogin(Guardian::getDefaultFortress()))->toBeNull();
});

test('a user the fortress keeps out is not logged in by another way of logging in', function () {
    Event::fake([LoggedIn::class]);
    $user = $this->createUser(['can_access' => false]);

    expect(fn () => app(PostAuthenticationFlow::class)->handle(new LoginAttempt($user, method: 'passkey')))
        ->toThrow(fn (HttpException $exception) => expect($exception->getStatusCode())->toBe(403));

    expect(Guardian::isAuthenticated())->toBeFalse();
    Event::assertNotDispatched(LoggedIn::class);
});

test('no step starts for a user the fortress keeps out', function () {
    $fortress = Guardian::getDefaultFortress()->authenticationStep('terms', AcceptTermsStep::class);
    $user = $this->createUser(['name' => 'Needs Terms', 'can_access' => false]);
    $flow = app(PostAuthenticationFlow::class);

    expect(fn () => $flow->handle(new LoginAttempt($user)))
        ->toThrow(fn (HttpException $exception) => expect($exception->getStatusCode())->toBe(403));

    expect($fortress->getAuthenticationStep('terms')->hasPendingState())->toBeFalse();
    expect($flow->findPendingLogin($fortress))->toBeNull();
});

test('a step cannot be completed for a user of another type with the same id', function () {
    Guardian::getDefaultFortress()->authenticationStep('terms', AcceptTermsStep::class);
    $user = $this->createUser(['name' => 'Needs Terms']);
    $flow = app(PostAuthenticationFlow::class);
    $flow->handle(new LoginAttempt($user));

    expect(fn () => $flow->complete('terms', (new Admin)->forceFill(['id' => $user->getKey()])))
        ->toThrow(AuthenticationStepNotPendingException::class);
});

test('a step failing to start leaves nothing pending', function () {
    Guardian::getDefaultFortress()->authenticationStep('failing', new class(Guardian::getDefaultFortress()) extends AcceptTermsStep
    {
        public function isRequired(LoginAttempt $login): bool
        {
            return true;
        }

        public function start(LoginAttempt $login): void
        {
            throw new RuntimeException('could not send the code');
        }
    });
    $user = $this->createUser();
    $flow = app(PostAuthenticationFlow::class);

    expect(fn () => $flow->handle(new LoginAttempt($user)))->toThrow(RuntimeException::class);

    expect(Session::has('guardian.default.pending-login'))->toBeFalse();
    expect(fn () => $flow->complete('failing', $user))->toThrow(AuthenticationStepNotPendingException::class);
});

test('a step failing to tell whether it is required leaves no earlier login pending', function () {
    Guardian::getDefaultFortress()->authenticationStep('failing', new class(Guardian::getDefaultFortress()) extends AcceptTermsStep
    {
        public function isRequired(LoginAttempt $login): bool
        {
            throw new RuntimeException('could not read the secret');
        }
    });
    Session::put('guardian.default.pending-login', ['step' => 'failing']);

    expect(fn () => app(PostAuthenticationFlow::class)->handle(new LoginAttempt($this->createUser())))->toThrow(RuntimeException::class);

    expect(Session::has('guardian.default.pending-login'))->toBeFalse();
});

test('a login waiting too long on a step starts over', function () {
    $this->freezeTime();
    Guardian::getDefaultFortress()->authenticationStep('terms', AcceptTermsStep::class);
    $user = $this->createUser(['name' => 'Needs Terms']);
    $flow = app(PostAuthenticationFlow::class);

    $flow->handle(new LoginAttempt($user));
    $this->travel(901)->seconds();

    expect(fn () => $flow->complete('terms', $user))->toThrow(AuthenticationStepNotPendingException::class);

    expect(Session::has('guardian.default.pending-login'))->toBeFalse();
    expect(Session::has('guardian.default.terms.user'))->toBeFalse();
    expect(Guardian::isAuthenticated())->toBeFalse();
});

test('the timeout counts from the first step, not from each one', function () {
    $this->freezeTime();
    Guardian::getDefaultFortress()
        ->authenticationStep('first', alwaysRequiredStep())
        ->authenticationStep('second', alwaysRequiredStep());
    $user = $this->createUser();
    $flow = app(PostAuthenticationFlow::class);

    $flow->handle(new LoginAttempt($user));
    $this->travel(800)->seconds();
    $flow->complete('first', $user);
    $this->travel(200)->seconds();

    expect(fn () => $flow->complete('second', $user))->toThrow(AuthenticationStepNotPendingException::class);
});

test('a login within the timeout goes on', function () {
    $this->freezeTime();
    Guardian::getDefaultFortress()->authenticationStep('terms', AcceptTermsStep::class)->authenticationStepTimeoutSeconds(60);
    $user = $this->createUser(['name' => 'Needs Terms']);
    $flow = app(PostAuthenticationFlow::class);

    $flow->handle(new LoginAttempt($user));
    $this->travel(60)->seconds();

    expect($flow->complete('terms', $user)->isAuthenticated())->toBeTrue();
});

test('without a timeout a login waits for ever', function () {
    $this->freezeTime();
    Guardian::getDefaultFortress()->authenticationStep('terms', AcceptTermsStep::class)->authenticationStepTimeoutSeconds(false);
    $user = $this->createUser(['name' => 'Needs Terms']);
    $flow = app(PostAuthenticationFlow::class);

    $flow->handle(new LoginAttempt($user));
    $this->travel(1)->days();

    expect($flow->complete('terms', $user)->isAuthenticated())->toBeTrue();
});

test('the steps are cleared even when a callback before logging in throws', function () {
    Guardian::getDefaultFortress()
        ->authenticationStep('terms', AcceptTermsStep::class)
        ->beforeLogin('not-today', fn (): never => throw new RuntimeException('not today'));
    $user = $this->createUser(['name' => 'Needs Terms']);
    $flow = app(PostAuthenticationFlow::class);

    $flow->handle(new LoginAttempt($user));

    expect(fn () => $flow->complete('terms', $user))->toThrow(RuntimeException::class);

    expect(Session::has('guardian.default.terms.user'))->toBeFalse();
    expect(Session::has('guardian.default.pending-login'))->toBeFalse();
    expect(Guardian::isAuthenticated())->toBeFalse();
});

test('the timeout is at least a second', function () {
    expect(fn (): Fortress => Guardian::getDefaultFortress()->authenticationStepTimeoutSeconds(0))
        ->toThrow(AuthenticationStepConfigurationException::class, AuthenticationStepConfigurationException::invalidTimeout('default', 0)->getMessage());
});

test('a timeout of one second is allowed', function () {
    expect(Guardian::getDefaultFortress()->authenticationStepTimeoutSeconds(1)->getLoginSettings()->authenticationStepTimeoutSeconds)->toBe(1);
});
