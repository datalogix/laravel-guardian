<?php

namespace Datalogix\Guardian\Tests\Feature\Concerns;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Http\Middleware\RequirePassword;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Facades\Session;

class HasPasswordConfirmationTest extends TestCase
{
    public function test_middleware_and_url_are_null_when_the_feature_is_disabled(): void
    {
        $fortress = Fortress::make()->id('example');

        $this->assertNull($fortress->getPasswordConfirmationMiddleware());
        $this->assertNull($fortress->passwordConfirmationUrl());
    }

    public function test_middleware_and_url_are_available_when_the_feature_is_enabled(): void
    {
        $fortress = Fortress::make()->basic();

        $this->assertSame(RequirePassword::class.':default', $fortress->getPasswordConfirmationMiddleware());
        $this->assertStringContainsString('/confirm-password', $fortress->passwordConfirmationUrl());
    }

    public function test_middleware_name_can_be_customized(): void
    {
        $fortress = Fortress::make()->basic()->passwordConfirmation(middlewareName: 'custom.confirm');

        $this->assertSame('custom.confirm', $fortress->getPasswordConfirmationMiddlewareName());
    }

    public function test_the_middleware_name_can_be_a_closure(): void
    {
        $fortress = Fortress::make()->basic()->passwordConfirmation(middlewareName: fn () => 'custom.confirm');

        $this->assertSame('custom.confirm:auth.password.confirm', $fortress->getPasswordConfirmationMiddleware());
    }

    public function test_an_alias_of_guardians_middleware_is_given_the_fortress(): void
    {
        app('router')->aliasMiddleware('fortress.confirm', RequirePassword::class);
        $fortress = Fortress::make()->basic()->passwordConfirmation(middlewareName: 'fortress.confirm');

        $this->assertSame('fortress.confirm:default', $fortress->getPasswordConfirmationMiddleware());
    }

    public function test_confirming_for_the_default_guard_also_satisfies_laravels_middleware(): void
    {
        Fortress::make()->basic()->markPasswordConfirmed(1234);

        $this->assertSame(1234, Session::get('auth.password_confirmed_at'));
    }

    public function test_confirming_for_another_guard_stays_with_that_guard(): void
    {
        $default = Fortress::make()->basic();
        $admin = Fortress::make()->admin()->guard('admin');

        $admin->markPasswordConfirmed();

        $this->assertNull(Session::get('auth.password_confirmed_at'));
        $this->assertTrue($admin->passwordWasRecentlyConfirmed());
        $this->assertFalse($default->passwordWasRecentlyConfirmed());
    }
}
