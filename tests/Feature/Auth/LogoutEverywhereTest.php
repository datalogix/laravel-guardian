<?php

namespace Datalogix\Guardian\Tests\Feature\Auth;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Events\RevokingAccess;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\BareGuard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use RuntimeException;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()]);
});

it('ends every session and remember me', function () {
    Event::fake([AccountEventRecorded::class]);
    Event::listen(RevokingAccess::class, fn (RevokingAccess $event): bool => $event->everywhere && $event->addLoggedOutSessions(1));
    $user = $this->createUser(['remember_token' => 'old-token']);

    expect(Guardian::logoutEverywhere($user))->toBe(1);

    expect($user->fresh()->remember_token)->not->toBe('old-token');
    $this->assertAccountEventRecorded(AccountEvent::LoggedOutEverywhere, $user, ['count' => 1]);
});

it('records the security event with the notes given', function () {
    Event::fake([AccountEventRecorded::class]);
    $user = $this->createUser();

    Guardian::logoutEverywhere($user, ['Your sessions were ended by the support team.']);

    Event::assertDispatchedTimes(AccountEventRecorded::class, 1);
    $this->assertAccountEventRecorded(AccountEvent::LoggedOutEverywhere, $user, ['notes' => ['Your sessions were ended by the support team.']]);
});

test('the event leaves out the count and the notes it does not have', function () {
    Event::fake([AccountEventRecorded::class]);
    $user = $this->createUser();

    Guardian::logoutEverywhere($user);

    $this->assertAccountEventRecorded(AccountEvent::LoggedOutEverywhere, $user, []);
});

test('a guard without a provider still logs the user out everywhere', function () {
    Event::fake([AccountEventRecorded::class]);
    Event::listen(RevokingAccess::class, fn (RevokingAccess $event) => $event->addLoggedOutSessions(2));
    Auth::extend('bare', fn (): BareGuard => new BareGuard);
    config(['auth.guards.bare' => ['driver' => 'bare']]);
    $user = $this->createUser(['remember_token' => 'old-token']);

    expect(Fortress::make()->basic('bare')->guard('bare')->logoutEverywhere($user))->toBe(2);

    // No provider to rotate it with: what the plugins revoke still ends.
    expect($user->fresh()->remember_token)->toBe('old-token');
    $this->assertAccountEventRecorded(AccountEvent::LoggedOutEverywhere, $user, ['count' => 2]);
});

test('logging out everywhere counts the sessions the listeners end', function () {
    Event::fake([AccountEventRecorded::class]);
    Event::listen(RevokingAccess::class, fn (RevokingAccess $event) => $event->addLoggedOutSessions(2));
    Event::listen(RevokingAccess::class, fn (RevokingAccess $event) => $event->addLoggedOutSessions(1));

    $user = $this->createUser();

    expect(Guardian::logoutEverywhere($user))->toBe(3);
    $this->assertAccountEventRecorded(AccountEvent::LoggedOutEverywhere, $user, ['count' => 3]);
});

test('the remember me ends even when a listener throws', function () {
    Event::listen(RevokingAccess::class, fn (): never => throw new RuntimeException('The sessions table is gone.'));
    $user = $this->createUser(['remember_token' => 'old-token']);

    try {
        Guardian::logoutEverywhere($user);
        $this->fail('The exception of the listener was swallowed.');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('The sessions table is gone.');
    }

    expect($user->fresh()->remember_token)->not->toBe('old-token');
});
