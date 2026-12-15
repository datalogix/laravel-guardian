<?php

namespace Datalogix\Guardian\Tests\Feature\Features;

use Datalogix\Guardian\Features\ConfirmPasswordFeature;
use Datalogix\Guardian\Features\EmailVerificationPromptFeature;
use Datalogix\Guardian\Features\Feature;
use Datalogix\Guardian\Features\ForgotPasswordFeature;
use Datalogix\Guardian\Features\LoginFeature;
use Datalogix\Guardian\Features\LogoutFeature;
use Datalogix\Guardian\Features\RegisterFeature;
use Datalogix\Guardian\Features\ResetPasswordFeature;
use Datalogix\Guardian\Features\VerifyEmailFeature;
use Datalogix\Guardian\Fortress;

// The keys the front-ends, the layouts and the slots know each page by: renaming one breaks them.

/**
 * @return array<int, array{class-string<Feature>, string}>
 */
function corePages(): array
{
    return [
        [LoginFeature::class, 'login'],
        [LogoutFeature::class, 'logout'],
        [RegisterFeature::class, 'register'],
        [ForgotPasswordFeature::class, 'forgot-password'],
        [ResetPasswordFeature::class, 'reset-password'],
        [ConfirmPasswordFeature::class, 'confirm-password'],
        [EmailVerificationPromptFeature::class, 'email-verification-prompt'],
        [VerifyEmailFeature::class, 'verify-email'],
    ];
}

test('each feature has the key of its page', function (string $feature, string $page) {
    expect((new $feature(Fortress::make()->basic()))->getPage())->toBe($page);
})->with(corePages());

test('every core feature has its page key above', function () {
    $features = array_map(fn (Feature $feature): string => $feature::class, Fortress::make()->getFeatures());

    expect($features)->toEqualCanonicalizing(array_column(corePages(), 0));
});
