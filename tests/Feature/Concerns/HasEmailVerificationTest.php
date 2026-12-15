<?php

namespace Datalogix\Guardian\Tests\Feature\Concerns;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\UserWithoutEmailVerification;

test('the limits of the email verification pages are their own', function () {
    $fortress = Fortress::make()->basic()->emailVerification(promptMaxAttempts: 2, verifyMaxAttempts: 9);

    expect($fortress->getEmailVerificationPromptFeature()->getMaxAttempts())->toBe(2);
    expect($fortress->getVerifyEmailFeature()->getMaxAttempts())->toBe(9);
});

test('configuring the email verification again keeps whether it is required', function () {
    expect(Fortress::make()->emailVerification(isRequired: false)->product()->isEmailVerificationRequired())->toBeFalse();
    expect(Fortress::make()->emailVerification()->isEmailVerificationRequired())->toBeTrue();
    expect(Fortress::make()->basic()->isEmailVerificationRequired())->toBeFalse();
});

test('only a user with nothing left to verify counts as verified', function () {
    $fortress = Fortress::make()->basic();

    expect($fortress->hasVerifiedEmail(new UserWithoutEmailVerification))->toBeTrue();
    expect($fortress->hasVerifiedEmail($this->createUser(['email_verified_at' => now()])))->toBeTrue();
    expect($fortress->hasVerifiedEmail($this->createUser(['email_verified_at' => null])))->toBeFalse();
    expect($fortress->hasVerifiedEmail(null))->toBeFalse();
});

test('the verification page sends emails even when verifying is not required', function () {
    $fortress = Fortress::make()->id('app')->login()->emailVerification(isRequired: false);

    expect($fortress->sendsEmails())->toBeTrue();
});

test('the page that verifies sends emails without the prompt', function () {
    $fortress = Fortress::make()->id('app')->emailVerification(promptRouteAction: false);

    expect($fortress->sendsEmails())->toBeTrue();
});
