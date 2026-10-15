<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Events\ServingGuardian;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Facades\Event;

class MiddlewareTest extends TestCase
{
    public function test_guests_are_redirected_to_login_for_authenticated_routes(): void
    {
        $response = $this->get('/confirm-password');

        $response->assertRedirect();
        $this->assertStringContainsString('/login', $response->headers->get('Location'));
    }

    public function test_authenticated_users_can_access_authenticated_routes(): void
    {
        $response = $this->actingAs($this->createUser())->post('/logout');

        $response->assertRedirect();
        $this->assertGuest();
    }

    public function test_users_without_fortress_access_are_forbidden(): void
    {
        $user = $this->createUser(['can_access' => false]);

        $response = $this->actingAs($user)->get('/confirm-password');

        $response->assertForbidden();
    }

    public function test_users_without_fortress_access_can_still_sign_out(): void
    {
        $this->actingAs($this->createUser(['can_access' => false]))->post('/logout')->assertRedirect();

        $this->assertGuest();
    }

    public function test_guests_signing_out_are_sent_on(): void
    {
        $this->post('/logout')->assertRedirect();
    }

    public function test_users_without_fortress_access_can_view_the_login_page_to_switch_accounts(): void
    {
        $this->actingAs($this->createUser(['can_access' => false]))->get('/login')->assertOk();
    }

    public function test_authenticated_users_are_redirected_away_from_the_login_page(): void
    {
        $response = $this->actingAs($this->createUser())->get('/login');

        $response->assertRedirect();
    }

    public function test_guests_can_view_the_login_page(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
    }

    public function test_serving_guardian_event_is_dispatched_on_every_request(): void
    {
        Event::fake([ServingGuardian::class]);

        $this->get('/login');

        Event::assertDispatched(ServingGuardian::class);
    }
}
