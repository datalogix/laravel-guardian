<?php

namespace Datalogix\Guardian\Tests\Feature\Concerns;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class PasswordWasRecentlyConfirmedTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'users']);

        parent::getEnvironmentSetUp($app);
    }

    protected function fortresses(): array
    {
        return [Fortress::make()->basic(), Fortress::make()->admin()->guard('admin')];
    }

    public static function confirmations(): array
    {
        return [
            'never confirmed' => [null, false],
            'a value that is not a timestamp' => ['yesterday', false],
            'confirmed a moment ago' => [fn () => time() - 60, true],
            'confirmed as a numeric string' => [fn () => (string) (time() - 60), true],
            'confirmed longer ago than the timeout' => [fn () => time() - 10801, false],
        ];
    }

    #[DataProvider('confirmations')]
    public function test_the_password_counts_as_recently_confirmed_only_within_the_timeout(mixed $confirmedAt, bool $recent): void
    {
        config(['auth.password_timeout' => 10800]);

        if ($confirmedAt !== null) {
            session()->put('guardian_password_confirmed_at_web', is_callable($confirmedAt) ? $confirmedAt() : $confirmedAt);
        }

        $this->assertSame($recent, Guardian::passwordWasRecentlyConfirmed());
    }

    public function test_a_password_confirmed_for_another_guard_does_not_count(): void
    {
        Guardian::getFortress('admin')->markPasswordConfirmed();

        $this->assertFalse(Guardian::passwordWasRecentlyConfirmed());
        $this->assertTrue(Guardian::getFortress('admin')->passwordWasRecentlyConfirmed());
    }

    public function test_laravel_password_confirm_middleware_still_sees_it(): void
    {
        Guardian::markPasswordConfirmed();

        $this->assertNotNull(session('auth.password_confirmed_at'));
    }
}
