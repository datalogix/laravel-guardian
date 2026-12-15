<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Responses\LoginResponse;
use Illuminate\Http\Request;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->emailVerification(isRequired: true)]);
});

test('an intended verification link is not diverted to the prompt', function () {
    $user = $this->createUser(['email_verified_at' => null]);
    $this->actingAs($user);
    $verifyUrl = Guardian::getDefaultFortress()->getVerifyEmailUrl($user);
    session()->put('url.intended', $verifyUrl);

    expect((new LoginResponse)->toResponse(Request::create('/'))->getTargetUrl())->toBe($verifyUrl);
});

test('a core requirement is removed', function () {
    $this->actingAs($this->createUser(['email_verified_at' => null]));
    expect(Guardian::findUnmetAuthenticatedRequirement(Guardian::user()))->not->toBeNull();

    Guardian::getDefaultFortress()->withoutAuthenticatedRequirement('email-verification');

    expect(Guardian::findUnmetAuthenticatedRequirement(Guardian::user()))->toBeNull();
});

test('an intended page of the requirement waits for it', function () {
    $this->actingAs($this->createUser(['email_verified_at' => null]));
    session()->put('url.intended', url('/billing'));

    expect((new LoginResponse)->toResponse(Request::create('/'))->getTargetUrl())->toBe(Guardian::getEmailVerificationPromptUrl());
});

test('a guest has no requirement unmet', function () {
    expect(Guardian::findUnmetAuthenticatedRequirement(null))->toBeNull();
});

test('the prompt of the verification is exempt from the requirements', function () {
    expect(Guardian::getDefaultFortress()->isRequirementExemptUrl(Guardian::getEmailVerificationPromptUrl()))->toBeTrue();
});
