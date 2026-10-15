<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire\Pages;

use Datalogix\Guardian\Framework\Livewire\Pages\ResetPassword;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Group;

#[Group('livewire')]
class ResetPasswordComponentTest extends TestCase
{
    public function test_it_renders_and_prefills_token_and_login_from_the_request(): void
    {
        $user = $this->createUser();
        $token = Password::broker()->createToken($user);

        Livewire::test(ResetPassword::class, ['token' => $token, 'login' => $user->email])
            ->assertOk()
            ->assertSet('token', $token)
            ->assertSet('login', $user->email);
    }

    public function test_submit_resets_the_password_with_a_valid_token(): void
    {
        $user = $this->createUser(['password' => Hash::make('old-password')]);
        $token = Password::broker()->createToken($user);

        Livewire::test(ResetPassword::class, ['token' => $token, 'login' => $user->email])
            ->set('password', 'NewPassword123!')
            ->set('password_confirmation', 'NewPassword123!')
            ->call('submit');

        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
    }

    public function test_submit_fails_for_an_invalid_token(): void
    {
        $user = $this->createUser();

        Livewire::test(ResetPassword::class, ['token' => 'invalid', 'login' => $user->email])
            ->set('password', 'NewPassword123!')
            ->set('password_confirmation', 'NewPassword123!')
            ->call('submit')
            ->assertHasErrors('login');
    }

    /**
     * The messages notified, through the alerts of tallkit: a flash would not outlive the request of the test.
     */
    protected function recordAlerts(): object
    {
        return $this->app->instance('tallkit', new class
        {
            public array $alerts = [];

            public function alert($message, $type = null): void
            {
                $this->alerts[] = [$message, $type];
            }
        });
    }

    public function test_a_link_without_its_token_tells_so_without_a_field_to_show_it(): void
    {
        $tallkit = $this->recordAlerts();
        $user = $this->createUser(['password' => Hash::make('old-password')]);

        Livewire::test(ResetPassword::class, ['token' => '', 'login' => $user->email])
            ->set('password', 'NewPassword123!')
            ->set('password_confirmation', 'NewPassword123!')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('password', '');

        $this->assertSame([[__('validation.required', ['attribute' => 'token']), 'danger']], $tallkit->alerts);
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_the_errors_of_the_fields_stay_under_them(): void
    {
        $tallkit = $this->recordAlerts();
        $user = $this->createUser();

        Livewire::test(ResetPassword::class, ['token' => 'token', 'login' => $user->email])
            ->set('password', 'NewPassword123!')
            ->set('password_confirmation', 'Another123!')
            ->call('submit')
            ->assertHasErrors('password');

        $this->assertSame([], $tallkit->alerts);
    }
}
