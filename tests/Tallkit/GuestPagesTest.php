<?php

namespace Datalogix\Guardian\Tests\Tallkit;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\Group;

#[Group('tallkit')]
class GuestPagesTest extends TallkitTestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->product()->emailVerification(isRequired: false)->default()];
    }

    public function test_login(): void
    {
        $this->assertRendersInBothLanguages(fn () => $this->get('/login'), [
            'Enter your details to access your account',
            'Remember me',
            'Forgot your password?',
        ]);
    }

    public function test_sign_up(): void
    {
        $this->assertRendersInBothLanguages(fn () => $this->get('/sign-up'), [
            'Create an account',
            'Enter your details to get started',
            'Confirm password',
        ]);
    }

    public function test_sign_up_asks_to_accept_terms_only_when_the_fortress_has_them(): void
    {
        $this->get('/sign-up')->assertOk()->assertDontSee('name="terms"', false);

        Guardian::getCurrentOrDefaultFortress()->signUp(termsUrl: 'https://example.com/terms');

        $this->get('/sign-up')->assertOk()->assertSee('name="terms"', false)->assertSee('href="https://example.com/terms"', false);
    }

    public function test_forgot_password(): void
    {
        $this->assertRendersInBothLanguages(fn () => $this->get('/forgot-password'), [
            'Forgot your password?',
            'Send reset link',
        ]);
    }

    public function test_reset_password(): void
    {
        $user = $this->createUser();
        $token = Password::broker()->createToken($user);

        $this->assertRendersInBothLanguages(fn () => $this->get(Guardian::getResetPasswordUrl($token, $user)), [
            'Reset your password',
            'Choose a new password for your account',
            'Confirm new password',
        ]);
    }
}
