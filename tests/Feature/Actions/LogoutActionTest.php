<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\Logout;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

class LogoutActionTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'users']);

        parent::getEnvironmentSetUp($app);
    }

    protected function withAnAdminFortress(): array
    {
        return [Fortress::make()->basic(), Fortress::make()->admin()->guard('admin')];
    }

    public function test_it_logs_the_user_out(): void
    {
        $user = $this->createUser();
        $this->actingAs($user);

        $this->assertTrue(Guardian::isAuthenticated());

        app(Logout::class)();

        $this->assertFalse(Guardian::isAuthenticated());
    }

    public function test_it_regenerates_the_session_token(): void
    {
        $this->actingAs($this->createUser());

        $originalToken = session()->token();

        app(Logout::class)();

        $this->assertNotSame($originalToken, session()->token());
    }

    #[WithFortresses('withAnAdminFortress')]
    public function test_it_forgets_the_remember_me_of_the_other_fortresses(): void
    {
        $this->actingAs($this->createUser());
        $admin = Auth::guard('admin')->getRecallerName();
        $this->app['request']->cookies->set($admin, 'remembered');

        app(Logout::class)();

        $this->assertTrue(Cookie::hasQueued($admin));
        $this->assertLessThan(time(), Cookie::queued($admin)->getExpiresTime());
    }
}
