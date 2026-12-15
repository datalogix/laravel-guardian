<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\ForgotPassword;
use Datalogix\Guardian\Actions\ResetPassword;
use Datalogix\Guardian\Actions\SendVerificationEmail;
use Datalogix\Guardian\Exceptions\EmailVerificationException;
use Datalogix\Guardian\Exceptions\PasswordResetException;
use Datalogix\Guardian\Fortress;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()]);
});

function reachTheLimit(): void
{
    Event::fake([Lockout::class]);

    // Every attempt finds the limit already reached.
    RateLimiter::shouldReceive('hit')->andReturn(PHP_INT_MAX);
    RateLimiter::shouldReceive('availableIn')->andReturn(42);
}

function assertLockedOut(string $exception, callable $action): void
{
    try {
        $action();
        test()->fail('The action ran past its limit.');
    } catch (ValidationException $thrown) {
        expect($thrown)->toBeInstanceOf($exception);
        expect($thrown->errors())->toBe($exception::rateLimited(42)->errors());
        Event::assertDispatched(Lockout::class);
    }
}

test('an action past its limit says how long to wait', function (string $action, array $data) {
    reachTheLimit();

    assertLockedOut(PasswordResetException::class, fn () => app($action)($data));
})->with([
    'forgot password' => [ForgotPassword::class, ['identifier' => 'someone@example.com']],
    'reset password' => [ResetPassword::class, ['token' => 'any-token', 'identifier' => 'someone@example.com', 'password' => 'NewPassword123!']],
]);

test('send verification email tells how long to wait', function () {
    Notification::fake();
    $user = $this->createUser(['email_verified_at' => null]);
    reachTheLimit();

    try {
        app(SendVerificationEmail::class)($user);
        $this->fail('The verification e-mail was not throttled.');
    } catch (EmailVerificationException $exception) {
        expect($exception->seconds)->toBe(42);
    }

    Notification::assertNothingSent();
    Event::assertDispatched(Lockout::class);
});
