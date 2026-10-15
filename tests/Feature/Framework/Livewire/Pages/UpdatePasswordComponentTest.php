<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire\Pages;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Livewire\Pages\UpdatePassword;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Group;

#[Group('livewire')]
class UpdatePasswordComponentTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->passwordUpdate()];
    }

    public function test_the_page_is_for_signed_in_users(): void
    {
        $this->get('/account/password')->assertRedirect(url('/login'));

        $this->actingAs($this->createUser())->get('/account/password')->assertOk();
    }

    public function test_submit_changes_the_password_and_forgets_every_field(): void
    {
        $user = $this->createUser(['password' => Hash::make('current-password-123')]);
        $this->actingAs($user);

        Livewire::test(UpdatePassword::class)
            ->set('current_password', 'current-password-123')
            ->set('password', 'new-password-123')
            ->set('password_confirmation', 'new-password-123')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertNoRedirect()
            ->assertSet('current_password', '')
            ->assertSet('password', '')
            ->assertSet('password_confirmation', '');

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
    }

    public function test_submit_shows_a_wrong_current_password(): void
    {
        $this->actingAs($this->createUser(['password' => Hash::make('current-password-123')]));

        Livewire::test(UpdatePassword::class)
            ->set('current_password', 'wrong')
            ->set('password', 'new-password-123')
            ->set('password_confirmation', 'new-password-123')
            ->call('submit')
            ->assertHasErrors('current_password');
    }
}
