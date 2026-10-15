<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Group;

#[Group('inertia')]
class UpdatePasswordControllerTest extends InertiaTestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->inertia()->basic()->passwordUpdate()->default()];
    }

    public function test_it_renders_the_page(): void
    {
        $this->actingAs($this->createUser());

        $this->assertPage($this->inertiaGet('/account/password'), 'Guardian/UpdatePassword', [
            'requiresCurrentPassword' => true,
            'endpoints.submit' => url('/account/password'),
        ]);
    }

    public function test_guests_are_sent_to_the_login(): void
    {
        $this->inertiaGet('/account/password')->assertRedirect(url('/login'));
    }

    public function test_submit_changes_the_password_and_stays_on_the_page(): void
    {
        $user = $this->createUser(['password' => Hash::make('current-password-123')]);

        $this->actingAs($user)->from('/account/password')->inertiaPost('/account/password', [
            'current_password' => 'current-password-123',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect(url('/account/password'))->assertSessionHas('status');

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_submit_validates_the_current_password(): void
    {
        $this->actingAs($this->createUser(['password' => Hash::make('current-password-123')]));

        $this->inertiaPost('/account/password', [
            'current_password' => 'wrong',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertSessionHasErrors('current_password');
    }
}
