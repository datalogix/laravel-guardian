<?php

namespace Datalogix\Guardian\Tests\Feature\Concerns;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()]);
});

test('the url of a page is the one of its route', function (string $getter, string $path) {
    expect(Guardian::{$getter}())->toBe(url($path));
})->with([
    'login' => ['getLoginUrl', '/login'],
    'logout' => ['getLogoutUrl', '/logout'],
    'forgot password' => ['getForgotPasswordUrl', '/forgot-password'],
    'register' => ['getRegisterUrl', '/register'],
    'confirm password' => ['getConfirmPasswordUrl', '/confirm-password'],
    'email verification prompt' => ['getEmailVerificationPromptUrl', '/email-verification/prompt'],
]);

test('the url of a page is null without its feature', function (string $getter) {
    expect(Fortress::make()->{$getter}())->toBeNull();
})->with([
    'login' => ['getLoginUrl'],
    'logout' => ['getLogoutUrl'],
    'forgot password' => ['getForgotPasswordUrl'],
    'register' => ['getRegisterUrl'],
    'confirm password' => ['getConfirmPasswordUrl'],
    'email verification prompt' => ['getEmailVerificationPromptUrl'],
]);
