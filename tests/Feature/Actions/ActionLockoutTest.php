<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\ForgotPassword;
use Datalogix\Guardian\Actions\ResetPassword;
use Datalogix\Guardian\Actions\SendEmailVerificationNotification;
use Datalogix\Guardian\Exceptions\EmailVerificationThrottledException;
use Datalogix\Guardian\Exceptions\ResetPasswordException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class ActionLockoutTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->product()->default()];
    }

    protected function signInWithConfirmedPassword()
    {
        $user = $this->createUser();
        $this->actingAs($user);
        Guardian::markPasswordConfirmed();

        return $user;
    }

    protected function reachTheLimit(): void
    {
        Event::fake([Lockout::class]);

        // Every attempt finds the limit already reached.
        RateLimiter::shouldReceive('hit')->andReturn(PHP_INT_MAX);
        RateLimiter::shouldReceive('availableIn')->andReturn(42);
    }

    protected function assertLockedOut(string $exception, callable $action): void
    {
        try {
            $action();
            $this->fail('The action ran past its limit.');
        } catch (ValidationException $thrown) {
            $this->assertInstanceOf($exception, $thrown);
            $this->assertSame($exception::rateLimited(42)->errors(), $thrown->errors());
            Event::assertDispatched(Lockout::class);
        }
    }

    public function test_forgot_password(): void
    {
        $this->reachTheLimit();

        $this->assertLockedOut(ResetPasswordException::class, fn () => app(ForgotPassword::class)(['login' => 'someone@example.com']));
    }

    public function test_reset_password(): void
    {
        $this->reachTheLimit();

        $this->assertLockedOut(ResetPasswordException::class, fn () => app(ResetPassword::class)([
            'token' => 'any-token',
            'login' => 'someone@example.com',
            'password' => 'NewPassword123!',
        ]));
    }

    public function test_send_email_verification_notification_tells_how_long_to_wait(): void
    {
        Notification::fake();
        $user = $this->createUser(['email_verified_at' => null]);
        $this->reachTheLimit();

        try {
            app(SendEmailVerificationNotification::class)($user);
            $this->fail('The verification e-mail was not throttled.');
        } catch (EmailVerificationThrottledException $exception) {
            $this->assertSame(42, $exception->seconds);
        }

        Notification::assertNothingSent();
        Event::assertDispatched(Lockout::class);
    }
}
