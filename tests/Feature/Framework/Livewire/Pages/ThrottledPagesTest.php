<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire\Pages;

use Datalogix\Guardian\Exceptions\LoginException;
use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Datalogix\Guardian\Exceptions\PasswordResetException;
use Datalogix\Guardian\Exceptions\RegistrationException;
use Datalogix\Guardian\Features\ConfirmPasswordFeature;
use Datalogix\Guardian\Features\ForgotPasswordFeature;
use Datalogix\Guardian\Features\LoginFeature;
use Datalogix\Guardian\Features\RegisterFeature;
use Datalogix\Guardian\Features\ResetPasswordFeature;
use Datalogix\Guardian\Framework\Livewire\Pages\ConfirmPassword;
use Datalogix\Guardian\Framework\Livewire\Pages\ForgotPassword;
use Datalogix\Guardian\Framework\Livewire\Pages\Login;
use Datalogix\Guardian\Framework\Livewire\Pages\Register;
use Datalogix\Guardian\Framework\Livewire\Pages\ResetPassword;
use Datalogix\Guardian\Guardian;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

pest()->group('livewire');

/**
 * Fills in an attempt that counts towards the limit of the page without logging in. The secrets are typed in again
 * before each submit, as the page clears them after each one.
 */
function fillInFailingAttempt(Testable $component): Testable
{
    return match ($component->instance()::class) {
        Login::class => $component->set('identifier', 'throttled@example.com')->set('password', 'wrong-password'),
        // The identifier is taken.
        Register::class => $component->set('name', 'New User')
            ->set('identifier', 'throttled@example.com')
            ->set('password', 'Password123!')
            ->set('password_confirmation', 'Password123!'),
        ForgotPassword::class => $component->set('identifier', 'throttled@example.com'),
        ResetPassword::class => $component->set('password', 'NewPassword123!')->set('password_confirmation', 'NewPassword123!'),
        ConfirmPassword::class => $component->set('password', 'wrong-password'),
    };
}

test('too many attempts are told under the field', function (string $page, string $feature, string $field, string $exception) {
    Notification::fake();
    $user = $this->createUser(['email' => 'throttled@example.com']);

    if ($page === ConfirmPassword::class) {
        $this->actingAs($user);
    }

    $component = $page === ResetPassword::class
        ? Livewire::test($page, ['token' => 'invalid', 'identifier' => 'throttled@example.com'])
        : Livewire::test($page);

    for ($i = 0; $i < Guardian::getCurrentOrDefaultFortress()->getFeature($feature)->getMaxAttempts(); $i++) {
        fillInFailingAttempt($component)->call('submit');

        expect($component->errors()->first($field))->not->toMatch($this->rateLimitedPattern($exception));
    }

    fillInFailingAttempt($component)->call('submit')->assertHasErrors($field);

    expect($component->errors()->first($field))->toMatch($this->rateLimitedPattern($exception));
})->with([
    'login' => [Login::class, LoginFeature::class, 'identifier', LoginException::class],
    'register' => [Register::class, RegisterFeature::class, 'identifier', RegistrationException::class],
    'forgot password' => [ForgotPassword::class, ForgotPasswordFeature::class, 'identifier', PasswordResetException::class],
    'reset password' => [ResetPassword::class, ResetPasswordFeature::class, 'identifier', PasswordResetException::class],
    'confirm password' => [ConfirmPassword::class, ConfirmPasswordFeature::class, 'password', PasswordConfirmationException::class],
]);
