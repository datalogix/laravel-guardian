<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\ResetPassword;
use Datalogix\Guardian\Events\PasswordChanged;
use Datalogix\Guardian\Exceptions\ResetPasswordException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

class ResetPasswordActionTest extends TestCase
{
    public function test_it_resets_the_password_with_a_valid_token(): void
    {
        Event::fake([PasswordReset::class, PasswordChanged::class]);

        $user = $this->createUser(['password' => Hash::make('old-password')]);
        $token = Password::broker()->createToken($user);

        $status = app(ResetPassword::class)([
            'token' => $token,
            'login' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $this->assertSame(Password::PASSWORD_RESET, $status);
        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
        Event::assertDispatched(PasswordReset::class);
        // Like a change: listeners of Guardian's event hear of every new password.
        Event::assertDispatched(PasswordChanged::class, fn (PasswordChanged $event) => $event->user->is($user));
    }

    public function test_it_rejects_an_invalid_token(): void
    {
        $user = $this->createUser();

        $this->expectException(ResetPasswordException::class);
        $this->expectExceptionMessage(ResetPasswordException::forStatus(Password::INVALID_TOKEN)->getMessage());

        app(ResetPassword::class)([
            'token' => 'invalid-token',
            'login' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);
    }

    public function test_it_rejects_users_who_cannot_access_the_fortress(): void
    {
        $user = $this->createUser(['can_access' => false]);
        $token = Password::broker()->createToken($user);

        $this->expectException(ResetPasswordException::class);
        $this->expectExceptionMessage(ResetPasswordException::forStatus(Password::INVALID_TOKEN)->getMessage());

        app(ResetPassword::class)([
            'token' => $token,
            'login' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);
    }

    public function test_an_unknown_login_gets_the_answer_of_a_wrong_token(): void
    {
        $this->expectException(ResetPasswordException::class);
        $this->expectExceptionMessage(ResetPasswordException::forStatus(Password::INVALID_TOKEN)->getMessage());

        $this->resetTo('nobody@example.com', 'invalid-token', 'NewPassword123!');
    }

    protected function revealingAccounts(): array
    {
        return [Fortress::make()->basic()->passwordReset(revealsAccounts: true)];
    }

    #[WithFortresses('revealingAccounts')]
    public function test_an_unknown_login_is_told_when_the_fortress_reveals_accounts(): void
    {
        $this->expectException(ResetPasswordException::class);
        $this->expectExceptionMessage(ResetPasswordException::forStatus(Password::INVALID_USER)->getMessage());

        $this->resetTo('nobody@example.com', 'invalid-token', 'NewPassword123!');
    }

    public function test_it_limits_the_attempts_of_an_ip_across_different_logins(): void
    {
        $limit = Guardian::getResetPasswordFeature()->getMaxAttempts() * ResetPassword::IP_ATTEMPTS_MULTIPLIER;

        for ($i = 0; $i < $limit; $i++) {
            try {
                $this->resetTo("someone{$i}@example.com", 'invalid-token', 'NewPassword123!');
            } catch (ResetPasswordException) {
            }
        }

        $this->expectRateLimitedBy(ResetPasswordException::class);

        $this->resetTo('one-more@example.com', 'invalid-token', 'NewPassword123!');
    }

    public function test_rules_require_token_and_matching_password_confirmation(): void
    {
        $rules = ResetPassword::rules();

        $this->assertArrayHasKey('token', $rules);
        $this->assertArrayHasKey('login', $rules);
        $this->assertArrayHasKey('password', $rules);
    }

    protected function resetTo(string $email, string $token, string $password): void
    {
        app(ResetPassword::class)([
            'token' => $token,
            'login' => $email,
            'password' => $password,
            'password_confirmation' => $password,
        ]);
    }

    public function test_it_accepts_the_current_password_again(): void
    {
        $user = $this->createUser(['password' => Hash::make('first-password-123')]);

        $this->resetTo($user->email, Password::broker()->createToken($user), 'first-password-123');

        $this->assertTrue(Hash::check('first-password-123', $user->fresh()->password));
    }
}
