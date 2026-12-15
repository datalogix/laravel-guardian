<?php

namespace Datalogix\Guardian\Tests\Feature\Testing;

use Datalogix\Guardian\Framework\Livewire\LivewireAdapter;
use Datalogix\Guardian\Support\Requests\IpLocation;
use Datalogix\Guardian\Support\Routing\GuestRedirect;
use Datalogix\Guardian\Testing\Fixtures\Prunables\RecordingPrunable;
use Datalogix\Guardian\Testing\TestCase;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\ServiceProvider;
use ReflectionProperty;

/**
 * A class, not a Pest file: it checks the state its tearDown() leaves, after the one of the TestCase ran.
 */
class TestCaseStaticStateTest extends TestCase
{
    protected function tearDown(): void
    {
        parent::tearDown();

        $this->assertNull(ResetPassword::$createUrlCallback);
        $this->assertNull(VerifyEmail::$createUrlCallback);

        foreach ([Authenticate::class, AuthenticateSession::class, AuthenticationException::class] as $class) {
            $this->assertNull((new ReflectionProperty($class, 'redirectToCallback'))->getValue(), $class);
        }

        $this->assertNull((new ReflectionProperty(IpLocation::class, 'resolver'))->getValue());
        $this->assertNull((new ReflectionProperty(LivewireAdapter::class, 'usesTallkit'))->getValue());
        $this->assertSame([], RecordingPrunable::$runs);
        $this->assertSame([], ServiceProvider::$publishes);
        $this->assertSame([], ServiceProvider::$publishGroups);
    }

    public function test_the_static_state_a_test_changes_is_reset_after_it(): void
    {
        ResetPassword::createUrlUsing(fn (): string => 'https://example.com/reset');
        VerifyEmail::createUrlUsing(fn (): string => 'https://example.com/verify');
        GuestRedirect::wrap();
        IpLocation::using(fn (): string => 'Brazil');
        LivewireAdapter::useTallkit(false);
        RecordingPrunable::$runs = [[['default'], 5]];

        $this->assertNotNull((new ReflectionProperty(Authenticate::class, 'redirectToCallback'))->getValue());
        $this->assertNotSame([], ServiceProvider::$publishGroups);
    }
}
