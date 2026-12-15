<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Exceptions\AuthenticatedRequirementConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Responses\LoginResponse;
use Datalogix\Guardian\Http\Responses\RegisterResponse;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()->emailVerification(isRequired: false),
    ]);
});

test('email verification is the core requirement', function () {
    expect(array_keys(Guardian::getDefaultFortress()->getAuthenticatedRequirements()))->toBe(['email-verification']);
});

test('a requirement placed first sends the user to its page', function () {
    $this->actingAs($this->createUser());
    Guardian::getDefaultFortress()->authenticatedRequirement(
        'accept-terms',
        fn (?Authenticatable $user, Fortress $fortress): bool => $user instanceof Authenticatable && $fortress->getId() === 'default',
        fn (): string => '/terms',
        before: 'email-verification',
    );

    expect(array_keys(Guardian::getDefaultFortress()->getAuthenticatedRequirements()))->toBe(['accept-terms', 'email-verification']);
    expect((new LoginResponse)->toResponse(Request::create('/'))->getTargetUrl())->toBe(url('/terms'));
    expect((new RegisterResponse)->toResponse(Request::create('/'))->getTargetUrl())->toBe(url('/terms'));
});

test('a requirement met lets the next one redirect', function () {
    $this->actingAs($this->createUser());
    Guardian::getDefaultFortress()
        ->authenticatedRequirement('accept-terms', fn (): bool => false, fn (): string => '/terms', before: 'email-verification')
        ->authenticatedRequirement('complete-profile', fn (): bool => true, fn (): string => '/profile', after: 'accept-terms');

    expect((new LoginResponse)->toResponse(Request::create('/'))->getTargetUrl())->toBe(url('/profile'));
});

test('logging out is exempt from the requirements', function () {
    expect(Guardian::getDefaultFortress()->isRequirementExemptUrl(Guardian::getDefaultFortress()->getLogoutUrl()))->toBeTrue();
});

test('a url of no route is not of the flow', function () {
    expect(Guardian::getDefaultFortress()->isRequirementExemptUrl(url('/nowhere')))->toBeFalse();
});

test('a requirement cannot be placed next to one that does not exist', function () {
    expect(fn (): Fortress => Fortress::make()->id('app')->authenticatedRequirement('accept-terms', fn (): bool => true, fn (): null => null, before: 'missing'))
        ->toThrow(AuthenticatedRequirementConfigurationException::class, AuthenticatedRequirementConfigurationException::unknownPosition('app', 'accept-terms', 'missing')->getMessage());
});

test('a requirement with a blank page keeps nobody out', function () {
    $user = $this->createUser();
    Guardian::getDefaultFortress()->authenticatedRequirement('accept-terms', fn (): bool => true, fn (): string => '');

    expect(Guardian::findUnmetAuthenticatedRequirement($user))->toBeNull();
});
