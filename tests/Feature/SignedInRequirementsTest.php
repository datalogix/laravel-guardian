<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Exceptions\SignedInRequirementException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Responses\LoginResponse;
use Datalogix\Guardian\Http\Responses\SignUpResponse;
use Datalogix\Guardian\Response\Redirector;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;

class SignedInRequirementsTest extends TestCase
{
    protected function fortresses(): array
    {
        return [
            Fortress::make()->basic()->emailVerification(isRequired: false)
                ->authenticatedRouteMiddleware(['ping']),
        ];
    }

    protected function emailVerificationRequired(): array
    {
        return [Fortress::make()->basic()->emailVerification(isRequired: true)];
    }

    public function test_email_verification_is_the_core_requirement(): void
    {
        $this->assertSame(
            ['email-verification'],
            array_keys(Guardian::getDefaultFortress()->getSignedInRequirements()),
        );
    }

    public function test_a_requirement_placed_first_sends_the_user_to_its_page(): void
    {
        $this->actingAs($this->createUser());
        Guardian::getDefaultFortress()->signedInRequirement(
            'accept-terms',
            fn (?Authenticatable $user, Fortress $fortress) => $user !== null && $fortress->getId() === 'default',
            fn () => Redirector::redirect('/terms'),
            before: 'email-verification',
        );

        $this->assertSame(['accept-terms', 'email-verification'], array_keys(Guardian::getDefaultFortress()->getSignedInRequirements()));
        $this->assertSame(url('/terms'), (new LoginResponse)->toResponse(Request::create('/'))->getTargetUrl());
        $this->assertSame(url('/terms'), (new SignUpResponse)->toResponse(Request::create('/'))->getTargetUrl());
    }

    public function test_a_requirement_met_lets_the_next_one_redirect(): void
    {
        $this->actingAs($this->createUser());
        Guardian::getDefaultFortress()
            ->signedInRequirement('accept-terms', fn () => false, fn () => Redirector::redirect('/terms'), before: 'email-verification')
            ->signedInRequirement('complete-profile', fn () => true, fn () => Redirector::redirect('/profile'), after: 'accept-terms');

        $this->assertSame(url('/profile'), (new LoginResponse)->toResponse(Request::create('/'))->getTargetUrl());
    }

    #[WithFortresses('emailVerificationRequired')]
    public function test_a_core_requirement_is_removed(): void
    {
        $this->actingAs($this->createUser(['email_verified_at' => null]));
        $this->assertNotNull(Guardian::getUnmetSignedInRequirement(Guardian::user()));

        Guardian::getDefaultFortress()->withoutSignedInRequirement('email-verification');

        $this->assertNull(Guardian::getUnmetSignedInRequirement(Guardian::user()));
    }

    public function test_a_requirement_cannot_be_placed_next_to_one_that_does_not_exist(): void
    {
        $this->expectException(SignedInRequirementException::class);

        Fortress::make()->id('app')->signedInRequirement('accept-terms', fn () => true, fn () => null, before: 'missing');
    }

    public function test_a_requirement_without_a_place_comes_last(): void
    {
        $fortress = Fortress::make()->id('app')
            ->signedInRequirement('accept-terms', fn () => true, fn () => null, before: 'email-verification')
            ->signedInRequirement('complete-profile', fn () => true, fn () => null);

        $this->assertSame(['accept-terms', 'email-verification', 'complete-profile'], array_keys($fortress->getSignedInRequirements()));
    }
}
