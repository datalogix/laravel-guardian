<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Facades\Route;

class RequirePasswordTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'users']);

        parent::getEnvironmentSetUp($app);
    }

    protected function fortresses(): array
    {
        return [
            Fortress::make()->basic(),
            Fortress::make()->admin()->guard('admin'),
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', Guardian::getFortress('admin')->getPasswordConfirmationMiddleware()])
            ->get('/admin/settings', fn () => 'settings');
    }

    public function test_a_password_confirmed_for_the_fortress_lets_the_user_in(): void
    {
        Guardian::getFortress('admin')->markPasswordConfirmed();

        $this->get('/admin/settings')->assertOk();
    }

    public function test_a_password_confirmed_for_another_fortress_does_not(): void
    {
        Guardian::getFortress('default')->markPasswordConfirmed();

        $this->get('/admin/settings')->assertRedirect(Guardian::getFortress('admin')->passwordConfirmationUrl());
    }

    public function test_a_json_request_gets_a_423_instead_of_a_redirect(): void
    {
        $this->getJson('/admin/settings')
            ->assertStatus(423)
            ->assertExactJson(['message' => 'Password confirmation required.']);
    }
}
