<?php

namespace Datalogix\Guardian\Tests\Feature\Auth;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Events\RevokingAccess;
use Datalogix\Guardian\Events\SignedOutEverywhere;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use Datalogix\GuardianPluginKit\Testing\Fixtures\BareGuard;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;

class SignOutEverywhereTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()];
    }

    public function test_it_ends_every_session_and_remember_me(): void
    {
        Event::fake([SignedOutEverywhere::class, AccountEventRecorded::class]);
        Event::listen(RevokingAccess::class, fn (RevokingAccess $event) => $event->everywhere && $event->addSessions(1));
        $user = $this->createUser(['password' => Hash::make('secret123'), 'remember_token' => 'old-token']);
        app(Login::class)(['login' => $user->email, 'password' => 'secret123']);

        $this->assertSame(1, Guardian::signOutEverywhere($user));

        $this->assertNotSame('old-token', $user->fresh()->remember_token);
        Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->event === AccountEvent::SignedOutEverywhere && $event->user->is($user));
        Event::assertDispatched(SignedOutEverywhere::class, fn ($event) => $event->sessions === 1);
    }

    protected function withSessionsElsewhere(): array
    {
        return [Fortress::make()->basic(), Fortress::make()->admin()->sessionCheck('elsewhere', fn () => true)];
    }

    #[WithFortresses('withSessionsElsewhere')]
    public function test_the_command_warns_when_the_fortress_does_not_track_its_sessions(): void
    {
        $this->createUser(['email' => 'jane@example.com']);

        $this->artisan('guardian:sign-out', ['users' => ['jane@example.com']])
            ->expectsOutputToContain('Nothing signs the open sessions out on their next request')
            ->assertSuccessful();
    }

    #[WithFortresses('withSessionsElsewhere')]
    public function test_the_command_does_not_warn_about_sessions_when_nobody_was_found(): void
    {
        $this->artisan('guardian:sign-out', ['users' => ['nobody@example.com']])
            ->doesntExpectOutputToContain('Nothing signs the open sessions out')
            ->assertFailed();
    }

    public function test_the_command_signs_users_out(): void
    {
        $user = $this->createUser(['email' => 'jane@example.com']);

        $this->artisan('guardian:sign-out', ['users' => ['Jane@example.com']])
            ->expectsOutput('Signed out jane@example.com (0 session(s)).')
            ->assertSuccessful();

        $this->artisan('guardian:sign-out', ['users' => ['nobody@example.com']])->assertFailed();
    }

    public function test_it_records_only_its_own_event(): void
    {
        Event::fake([AccountEventRecorded::class]);
        $user = $this->createUser();

        Guardian::signOutEverywhere($user);

        $this->assertSame([AccountEvent::SignedOutEverywhere], Event::dispatched(AccountEventRecorded::class)->map(fn (array $dispatched) => $dispatched[0]->event)->all());
    }

    public function test_it_records_the_security_event_with_the_notes_given(): void
    {
        Event::fake([AccountEventRecorded::class]);
        $user = $this->createUser();

        Guardian::signOutEverywhere($user, ['Your sessions were ended by the support team.']);

        Event::assertDispatchedTimes(AccountEventRecorded::class, 1);
        Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->user->is($user)
            && $event->event === AccountEvent::SignedOutEverywhere
            && $event->details['notes'] === ['Your sessions were ended by the support team.']);
        $this->assertContains('Your sessions were ended by the support team.', AccountEvent::SignedOutEverywhere->lines(['notes' => ['Your sessions were ended by the support team.']]));
    }

    public function test_the_command_fails_when_a_user_is_missing(): void
    {
        $this->createUser(['email' => 'jane@example.com']);

        $this->artisan('guardian:sign-out', ['users' => ['jane@example.com', 'nobody@example.com']])
            ->expectsOutput('Users not found: nobody@example.com')
            ->assertFailed();
    }

    public function test_a_guard_without_a_provider_still_signs_the_user_out_everywhere(): void
    {
        Event::fake([SignedOutEverywhere::class]);
        Event::listen(RevokingAccess::class, fn (RevokingAccess $event) => $event->addSessions(2));
        Auth::extend('bare', fn () => new BareGuard);
        config(['auth.guards.bare' => ['driver' => 'bare']]);
        $user = $this->createUser(['remember_token' => 'old-token']);

        $this->assertSame(2, Fortress::make()->basic('bare')->guard('bare')->signOutEverywhere($user));

        // No provider to rotate it with: what the plugins revoke still ends.
        $this->assertSame('old-token', $user->fresh()->remember_token);
        Event::assertDispatched(SignedOutEverywhere::class, fn ($event) => $event->sessions === 2);
    }
}
