<?php

namespace Datalogix\Guardian\Tests\Tallkit;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianPluginKit\Testing\Fixtures\User;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Group;

#[Group('tallkit')]
class AccountPagesTest extends TallkitTestCase
{
    protected function fortresses(): array
    {
        return [
            Fortress::make()->product()->default()
                ->emailVerification(isRequired: false)
                ->passwordUpdate(),
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    protected function signIn(array $attributes = []): User
    {
        $user = $this->createUser(['email' => 'me@example.com', 'email_verified_at' => now(), ...$attributes]);
        $this->actingAs($user);

        return $user;
    }

    public function test_update_password(): void
    {
        $this->signIn();

        $this->assertRendersInBothLanguages(fn () => $this->get('/account/password'), [
            'Enter your current password, then choose a new one.',
            'Current password',
            'New password',
        ]);
    }

    public function test_update_password_after_confirming_another_way(): void
    {
        $this->signIn();
        Guardian::markPasswordConfirmed(via: 'passkey');

        $this->get('/account/password')->assertOk()->assertDontSee(__('Current password'));
    }

    public function test_email_verification_prompt(): void
    {
        $this->signIn(['email_verified_at' => null]);

        $this->assertRendersInBothLanguages(fn () => $this->get('/email-verification/prompt'), [
            'Verify your email',
            'Resend verification email',
        ]);
    }
}
