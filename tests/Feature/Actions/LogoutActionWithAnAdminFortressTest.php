<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\Logout;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Events\LoggingOut;
use Datalogix\Guardian\Fortress;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Event;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'users']);

    $this->withFortresses(fn (): array => [Fortress::make()->basic(), Fortress::make()->admin()->guard('admin')]);
});

it('forgets the remember me of the other fortresses', function () {
    $this->actingAs($this->createUser());
    $admin = Auth::guard('admin')->getRecallerName();
    $this->app['request']->cookies->set($admin, 'remembered');

    app(Logout::class)();

    expect(Cookie::hasQueued($admin))->toBeTrue();
    expect(Cookie::queued($admin)->getExpiresTime())->toBeLessThan(time());
});

test('a remember me the browser does not have is left alone', function () {
    $this->actingAs($this->createUser());

    app(Logout::class)();

    expect(Cookie::hasQueued(Auth::guard('admin')->getRecallerName()))->toBeFalse();
});

test('the user of another fortress sharing the session is logged out too', function () {
    $this->actingAs($user = $this->createUser(['email' => 'jane@example.com']));
    Auth::guard('admin')->login($admin = $this->createUser(['email' => 'admin@example.com']));
    Event::fake([AccountEventRecorded::class, LoggingOut::class]);

    app(Logout::class)();

    Event::assertDispatchedTimes(AccountEventRecorded::class, 2);
    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event): bool => $event->type === AccountEvent::LoggedOut
        && $event->user->is($user) && $event->fortress->getId() === 'default');
    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event): bool => $event->type === AccountEvent::LoggedOut
        && $event->user->is($admin) && $event->fortress->getId() === 'admin');
    Event::assertDispatched(LoggingOut::class, fn (LoggingOut $event): bool => $event->fortress->getId() === 'admin' && $event->user?->is($admin) === true);
});

test('another fortress nobody is logged in to records nothing', function () {
    $this->actingAs($this->createUser());
    $this->app['request']->cookies->set(Auth::guard('admin')->getRecallerName(), 'remembered');
    Event::fake([AccountEventRecorded::class, LoggingOut::class]);

    app(Logout::class)();

    Event::assertDispatchedTimes(AccountEventRecorded::class, 1);
    Event::assertDispatchedTimes(LoggingOut::class, 1);
    expect(Auth::guard('admin')->hasUser())->toBeFalse();
});
