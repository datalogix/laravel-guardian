<?php

namespace Datalogix\Guardian\Tests\Feature\Concerns;

use Datalogix\Guardian\Exceptions\UnsupportedAuthGuardException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Fixtures\BareGuardWithProvider;
use Datalogix\Guardian\Tests\Fixtures\BareUserProvider;
use Datalogix\GuardianPluginKit\Testing\Fixtures\BareGuard;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Facades\Auth;

class HasAuthUnsupportedGuardTest extends TestCase
{
    protected function bareGuardFortress(): Fortress
    {
        Auth::extend('bare', fn () => new BareGuard);
        config(['auth.guards.bare' => ['driver' => 'bare']]);

        return Fortress::make()->guard('bare');
    }

    public function test_auth_with_provider_throws_for_a_guard_without_get_provider(): void
    {
        $this->expectException(UnsupportedAuthGuardException::class);
        $this->expectExceptionMessage(UnsupportedAuthGuardException::forGuard('bare', BareGuard::class)->getMessage());

        $this->bareGuardFortress()->authWithProvider();
    }

    public function test_auth_provider_throws_for_a_guard_without_get_provider(): void
    {
        $this->expectException(UnsupportedAuthGuardException::class);
        $this->expectExceptionMessage(UnsupportedAuthGuardException::forGuard('bare', BareGuard::class)->getMessage());

        $this->bareGuardFortress()->authProvider();
    }

    public function test_auth_model_class_throws_for_a_guard_without_get_provider(): void
    {
        $this->expectException(UnsupportedAuthGuardException::class);
        $this->expectExceptionMessage(UnsupportedAuthGuardException::forGuard('bare', BareGuard::class)->getMessage());

        $this->bareGuardFortress()->authModelClass();
    }

    public function test_auth_model_class_throws_for_a_provider_without_get_model(): void
    {
        Auth::extend('bare-with-provider', fn () => new BareGuardWithProvider);
        config(['auth.guards.bare-with-provider' => ['driver' => 'bare-with-provider']]);

        $fortress = Fortress::make()->guard('bare-with-provider');

        $this->assertNotNull($fortress->authProvider());

        $this->expectException(UnsupportedAuthGuardException::class);
        $this->expectExceptionMessage(UnsupportedAuthGuardException::forProvider('bare-with-provider', BareUserProvider::class)->getMessage());

        $fortress->authModelClass();
    }
}
