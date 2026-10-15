<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Exceptions\AuthenticationStepException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Responses\LoginResponse;
use Datalogix\Guardian\Support\AuthenticationFlowResult;
use Datalogix\Guardian\Support\PostAuthenticationFlow;
use Datalogix\Guardian\Support\SignIn;
use Datalogix\GuardianPluginKit\Testing\Fixtures\Steps\AcceptTermsResponse;
use Datalogix\GuardianPluginKit\Testing\Fixtures\Steps\AcceptTermsStep;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Facades\Session;
use RuntimeException;

class AuthenticationStepsTest extends TestCase
{
    public function test_the_core_has_no_steps_of_its_own(): void
    {
        $this->assertSame([], Fortress::make()->id('app')->getAuthenticationSteps());
    }

    public function test_a_step_is_placed_before_or_after_another(): void
    {
        $fortress = Fortress::make()->id('app')
            ->authenticationStep('plan', AcceptTermsStep::class)
            ->authenticationStep('terms', AcceptTermsStep::class, before: 'plan')
            ->authenticationStep('welcome', AcceptTermsStep::class, after: 'plan')
            ->authenticationStep('intro', AcceptTermsStep::class, before: 'terms');

        $this->assertSame(
            ['intro', 'terms', 'plan', 'welcome'],
            array_keys($fortress->getAuthenticationSteps()),
        );
    }

    public function test_a_step_of_the_same_name_is_replaced_where_it_is(): void
    {
        $replacement = new AcceptTermsStep(Fortress::make()->id('other'));
        $fortress = Fortress::make()->id('app')
            ->authenticationStep('plan', AcceptTermsStep::class)
            ->authenticationStep('welcome', AcceptTermsStep::class)
            ->authenticationStep('plan', $replacement);

        $this->assertSame(['plan', 'welcome'], array_keys($fortress->getAuthenticationSteps()));
        $this->assertSame($replacement, $fortress->getAuthenticationStep('plan'));
    }

    public function test_a_step_is_moved_when_placed_again(): void
    {
        $fortress = Fortress::make()->id('app')
            ->authenticationStep('plan', AcceptTermsStep::class)
            ->authenticationStep('terms', AcceptTermsStep::class)
            ->authenticationStep('plan', AcceptTermsStep::class, after: 'terms');

        $this->assertSame(['terms', 'plan'], array_keys($fortress->getAuthenticationSteps()));
    }

    public function test_a_step_is_removed(): void
    {
        $fortress = Fortress::make()->id('app')
            ->authenticationStep('plan', AcceptTermsStep::class)
            ->authenticationStep('terms', AcceptTermsStep::class)
            ->withoutAuthenticationStep('plan');

        $this->assertFalse($fortress->hasAuthenticationStep('plan'));
        $this->assertTrue($fortress->hasAuthenticationStep('terms'));
    }

    public function test_placing_a_step_next_to_an_unknown_one_fails(): void
    {
        $this->expectException(AuthenticationStepException::class);
        $this->expectExceptionMessage(AuthenticationStepException::unknownPosition('app', 'terms', 'missing')->getMessage());

        Fortress::make()->id('app')->authenticationStep('terms', AcceptTermsStep::class, before: 'missing');
    }

    public function test_an_unknown_step_fails(): void
    {
        $this->expectException(AuthenticationStepException::class);
        $this->expectExceptionMessage(AuthenticationStepException::unknown('app', 'missing')->getMessage());

        Fortress::make()->id('app')->getAuthenticationStep('missing');
    }

    public function test_a_required_step_stops_signing_in_and_sends_to_its_page(): void
    {
        Guardian::getDefaultFortress()->authenticationStep('terms', AcceptTermsStep::class);
        $user = $this->createUser(['name' => 'Needs Terms']);

        $result = app(Login::class)(['login' => $user->email, 'password' => 'password']);

        $this->assertEquals(AuthenticationFlowResult::pending('terms'), $result);
        $this->assertTrue($result->isPending('terms'));
        $this->assertFalse(Guardian::isAuthenticated());
        $this->assertSame($user->getKey(), Session::get('terms.user'));
        $this->assertInstanceOf(AcceptTermsResponse::class, Guardian::respondToAuthenticationFlow($result, LoginResponse::class));
    }

    public function test_a_step_not_required_lets_the_user_in(): void
    {
        Guardian::getDefaultFortress()->authenticationStep('terms', AcceptTermsStep::class);
        $user = $this->createUser();

        $result = app(Login::class)(['login' => $user->email, 'password' => 'password']);

        $this->assertTrue($result->isAuthenticated());
        $this->assertInstanceOf(LoginResponse::class, Guardian::respondToAuthenticationFlow($result, LoginResponse::class));
    }

    public function test_the_other_steps_are_cleared_when_one_starts(): void
    {
        $always = new class extends AcceptTermsStep
        {
            public function isRequired(SignIn $signIn): bool
            {
                return true;
            }

            public function start(SignIn $signIn): void {}

            public function clear(): void {}
        };

        Guardian::getDefaultFortress()
            ->authenticationStep('terms', AcceptTermsStep::class)
            ->authenticationStep('always', $always, before: 'terms');
        Session::put('terms.user', 'left by an earlier sign-in');

        app(PostAuthenticationFlow::class)->handle($this->createUser());

        $this->assertFalse(Session::has('terms.user'));
    }

    public function test_every_step_is_cleared_once_signed_in(): void
    {
        Guardian::getDefaultFortress()->authenticationStep('terms', AcceptTermsStep::class);
        Session::put('terms.user', 'left by an earlier sign-in');

        app(PostAuthenticationFlow::class)->handle($this->createUser());

        $this->assertTrue(Guardian::isAuthenticated());
        $this->assertFalse(Session::has('terms.user'));
    }

    public function test_the_callbacks_get_how_the_user_signed_in(): void
    {
        $calls = [];
        $user = $this->createUser();

        Guardian::getDefaultFortress()
            ->beforeSignIn(function (SignIn $signIn) use (&$calls) {
                $calls[] = ['before', Guardian::isAuthenticated(), $signIn->method, $signIn->context, $signIn->details];
            })
            ->afterSignIn(function (SignIn $signIn) use (&$calls) {
                $calls[] = ['after', Guardian::isAuthenticated(), $signIn->user->getKey(), $signIn->remember];
            });

        $flow = app(PostAuthenticationFlow::class);
        $flow->handle($user, true, 'passkey', ['plan' => 'pro'], ['source' => 'newsletter']);

        $this->assertSame([
            ['before', false, 'passkey', ['plan' => 'pro'], ['source' => 'newsletter']],
            ['after', true, $user->getKey(), true],
        ], $calls);
    }

    public function test_the_details_of_a_step_passed_later_reach_the_callbacks(): void
    {
        $details = null;
        Guardian::getDefaultFortress()->afterSignIn(function (SignIn $signIn) use (&$details) {
            $details = [$signIn->method, $signIn->details];
        });

        $flow = app(PostAuthenticationFlow::class);
        $user = $this->createUser(['name' => 'Needs Terms']);
        Guardian::getDefaultFortress()->authenticationStep('terms', AcceptTermsStep::class);

        $flow->handle($user, method: 'passkey');
        $flow->finalize($user, details: ['terms' => 'accepted']);

        $this->assertSame(['passkey', ['terms' => 'accepted']], $details);
    }

    public function test_an_exception_before_signing_in_keeps_the_user_out(): void
    {
        Guardian::getDefaultFortress()->beforeSignIn(fn () => throw new RuntimeException('not today'));

        try {
            app(PostAuthenticationFlow::class)->handle($this->createUser());
            $this->fail('Expected the callback to throw.');
        } catch (RuntimeException $exception) {
            $this->assertSame('not today', $exception->getMessage());
        }

        $this->assertFalse(Guardian::isAuthenticated());
    }
}
