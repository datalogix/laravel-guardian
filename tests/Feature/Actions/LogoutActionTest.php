<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\Logout;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Events\LoggingOut;
use Datalogix\Guardian\Guardian;
use Illuminate\Support\Facades\Event;
use RuntimeException;

test('logging out records the event', function () {
    Event::fake([AccountEventRecorded::class]);
    $user = $this->createUser();
    $this->actingAs($user);

    app(Logout::class)();

    $this->assertAccountEventRecorded(AccountEvent::LoggedOut, $user);
});

it('regenerates the session token', function () {
    $this->actingAs($this->createUser());

    $originalToken = session()->token();

    app(Logout::class)();

    expect(session()->token())->not->toBe($originalToken);
});

test('logging out tells the listeners first', function () {
    $user = $this->createUser();
    $this->actingAs($user);
    $authenticated = null;
    Event::listen(LoggingOut::class, function (LoggingOut $event) use (&$authenticated): void {
        $authenticated = $event->user?->is(Guardian::user());
    });

    app(Logout::class)();

    expect($authenticated)->toBeTrue();
    $this->assertGuest();
});

test('a listener that fails still lets the user out', function () {
    $user = $this->createUser();
    $this->actingAs($user);
    Event::listen(LoggingOut::class, fn () => throw new RuntimeException('listener failed'));

    expect(fn () => app(Logout::class)())->toThrow(RuntimeException::class, 'listener failed')
        ->and(Guardian::isAuthenticated())->toBeFalse();
});
