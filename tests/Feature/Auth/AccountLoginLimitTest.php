<?php

namespace Datalogix\Guardian\Tests\Feature\Auth;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Actions\ResetPassword;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Exceptions\LoginException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use Datalogix\GuardianPluginKit\Testing\Fixtures\Admin;
use Datalogix\GuardianPluginKit\Testing\Fixtures\BareGuard;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Auth\Events\Attempting;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use ReflectionMethod;

class AccountLoginLimitTest extends TestCase
{
    /**
     * @var array<int, AccountEventRecorded>
     */
    protected array $recorded = [];

    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->login(maxAttemptsPerAccount: 3)];
    }

    protected function withoutIt(): array
    {
        return [Fortress::make()->basic()];
    }

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => Admin::class]);
        $app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'admins']);
        $app['auth']->extend('bare', fn () => new BareGuard);
        $app['config']->set('auth.guards.bare', ['driver' => 'bare']);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Event::listen(AccountEventRecorded::class, function (AccountEventRecorded $event) {
            $this->recorded[] = $event;
        });
    }

    /**
     * @return array<int, AccountEventRecorded>
     */
    protected function loginFailures(): array
    {
        return array_values(array_filter($this->recorded, fn (AccountEventRecorded $event) => $event->event === AccountEvent::LoginFailures));
    }

    /**
     * Each one from another IP address, so the limit of each address never counts.
     */
    protected function failFromManyAddresses(string $login, int $times): int
    {
        $failures = 0;

        for ($i = 1; $i <= $times; $i++) {
            $this->app['request']->server->set('REMOTE_ADDR', "10.0.0.{$i}");

            try {
                app(Login::class)(['login' => $login, 'password' => 'wrong-password']);
            } catch (LoginException) {
                $failures++;
            }
        }

        return $failures;
    }

    public function test_failures_from_every_address_pause_the_account_and_tell_its_user_once(): void
    {
        $user = $this->createUser(['email' => 'jane@example.com', 'password' => Hash::make('secret123')]);
        $this->failFromManyAddresses('jane@example.com', 5);

        try {
            app(Login::class)(['login' => 'jane@example.com', 'password' => 'secret123']);
            $this->fail('The paused account signed in.');
        } catch (LoginException $exception) {
            $this->assertStringContainsString('this account', $exception->errors()['login'][0]);
        }

        $this->assertGuest();
        $this->assertCount(1, $this->loginFailures());
        $this->assertTrue($this->loginFailures()[0]->user->is($user));
        $this->assertSame(['count' => 3], $this->loginFailures()[0]->details);
        $this->assertContains(
            'Too many failed attempts on the account: signing in with a password was paused for an hour',
            array_map(fn (AccountEventRecorded $event) => $event->event->describe($event->details), $this->recorded),
        );

        $this->travel(61)->minutes();

        app(Login::class)(['login' => 'jane@example.com', 'password' => 'secret123']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_the_attempt_counts_against_the_account_before_the_password_is_checked(): void
    {
        $this->createUser(['email' => 'jane@example.com']);
        $accountKey = (new ReflectionMethod(Login::class, 'accountThrottleKey'))->invoke(app(Login::class), Guardian::getDefaultFortress(), 'jane@example.com');
        $counted = null;

        // Concurrent attempts see each other: none of them can slip under the limit.
        Event::listen(Attempting::class, function () use ($accountKey, &$counted) {
            $counted = RateLimiter::attempts($accountKey);
        });

        $this->failFromManyAddresses('jane@example.com', 1);

        $this->assertSame(1, $counted);
    }

    public function test_the_pause_fires_the_lockout_event(): void
    {
        Event::fake([Lockout::class]);
        $this->createUser(['email' => 'jane@example.com']);

        $this->failFromManyAddresses('jane@example.com', 4);

        // Once reaching the limit, once refusing the fourth attempt.
        Event::assertDispatchedTimes(Lockout::class, 2);
    }

    public function test_resetting_the_password_ends_the_pause(): void
    {
        $user = $this->createUser(['email' => 'jane@example.com']);
        $this->failFromManyAddresses('jane@example.com', 3);

        app(ResetPassword::class)([
            'token' => Password::broker()->createToken($user),
            'email' => 'jane@example.com',
            'password' => 'Chosen-password-1',
            'password_confirmation' => 'Chosen-password-1',
        ]);

        app(Login::class)(['login' => 'jane@example.com', 'password' => 'Chosen-password-1']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_signing_in_clears_the_failures(): void
    {
        $user = $this->createUser(['email' => 'jane@example.com', 'password' => Hash::make('secret123')]);

        $this->failFromManyAddresses('jane@example.com', 2);
        app(Login::class)(['login' => 'jane@example.com', 'password' => 'secret123']);
        Guardian::auth()->logout();

        $this->failFromManyAddresses('jane@example.com', 2);
        app(Login::class)(['login' => 'jane@example.com', 'password' => 'secret123']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_made_up_logins_are_paused_alike(): void
    {
        $this->failFromManyAddresses('nobody@example.com', 3);

        try {
            app(Login::class)(['login' => 'nobody@example.com', 'password' => 'wrong-password']);
            $this->fail('The limit did not hold.');
        } catch (LoginException $exception) {
            $this->assertStringContainsString('this account', $exception->errors()['login'][0]);
        }

        $this->assertEmpty($this->loginFailures());
    }

    protected function withAnAdminFortress(): array
    {
        return [
            Fortress::make()->basic()->login(maxAttemptsPerAccount: 3),
            Fortress::make()->admin()->guard('admin')->login(maxAttemptsPerAccount: 3),
        ];
    }

    #[WithFortresses('withAnAdminFortress')]
    public function test_a_new_password_does_not_end_the_pause_of_an_admin_with_the_same_login(): void
    {
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
        $customer = $this->createUser(['email' => 'jane@example.com']);
        Guardian::setCurrentFortress(Guardian::getFortress('admin'));
        $this->failFromManyAddresses('jane@example.com', 3);

        app(Login::class)->clearAccountFailures($customer);

        $this->expectException(LoginException::class);
        $this->expectExceptionMessage('this account');

        app(Login::class)(['login' => 'jane@example.com', 'password' => 'wrong-password']);
    }

    protected function withTwoFortressesOfTheSameUsers(): array
    {
        return [
            Fortress::make()->basic()->login(maxAttemptsPerAccount: 3),
            Fortress::make()->basic('members')->path('members')->login(maxAttemptsPerAccount: 3),
        ];
    }

    #[WithFortresses('withTwoFortressesOfTheSameUsers')]
    public function test_fortresses_of_the_same_users_share_the_pause(): void
    {
        $this->createUser(['email' => 'jane@example.com']);
        $this->failFromManyAddresses('jane@example.com', 2);
        Guardian::setCurrentFortress(Guardian::getFortress('members'));
        $this->failFromManyAddresses('jane@example.com', 1);

        $this->expectException(LoginException::class);
        $this->expectExceptionMessage('this account');

        app(Login::class)(['login' => 'jane@example.com', 'password' => 'wrong-password']);
    }

    protected function byLogin(): array
    {
        return [Fortress::make()->basic()->identifierKey('login')->login(maxAttemptsPerAccount: 3)];
    }

    #[WithFortresses('byLogin')]
    public function test_spelling_the_login_another_way_counts_against_the_same_account(): void
    {
        $this->failFromManyAddresses('Admin1', 1);
        $this->failFromManyAddresses('aDmin1', 1);
        $this->failFromManyAddresses('ADMIN1', 1);

        $this->expectException(LoginException::class);
        $this->expectExceptionMessage('this account');

        app(Login::class)(['login' => 'admin1', 'password' => 'wrong-password']);
    }

    #[WithFortresses('withoutIt')]
    public function test_it_is_off_by_default(): void
    {
        $user = $this->createUser(['email' => 'jane@example.com', 'password' => Hash::make('secret123')]);

        $this->failFromManyAddresses('jane@example.com', 10);
        app(Login::class)(['login' => 'jane@example.com', 'password' => 'secret123']);

        $this->assertAuthenticatedAs($user);
    }

    protected function withAFortressWithoutAProvider(): array
    {
        return [
            Fortress::make()->basic()->login(maxAttemptsPerAccount: 3),
            Fortress::make()->basic('bare')->path('bare')->guard('bare')->login(maxAttemptsPerAccount: 3),
        ];
    }

    #[WithFortresses('withAFortressWithoutAProvider')]
    public function test_a_new_password_ends_the_pause_while_a_fortress_has_no_users_to_compare(): void
    {
        $user = $this->createUser(['email' => 'jane@example.com']);
        $this->failFromManyAddresses('jane@example.com', 3);

        app(Login::class)->clearAccountFailures($user);

        app(Login::class)(['login' => 'jane@example.com', 'password' => 'password']);
        $this->assertAuthenticatedAs($user);
    }
}
