<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Requests\RequestOrigin;
use Illuminate\Support\Facades\Event;

test('the console has no ip address or device', function () {
    Event::fake([AccountEventRecorded::class]);
    $this->freezeTime();
    RequestOrigin::markAsConsole($this->app['request']);
    $user = $this->createUser();

    Guardian::recordAccountEvent($user, AccountEvent::PasswordChanged);

    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event): bool => $event->ipAddress === null
        && $event->userAgent === null
        && $event->occurredAt->eq(now())
        && $event->details === []);
});

test('a user agent that is not valid utf8 is kept valid', function () {
    $this->app['request']->headers->set('User-Agent', "Mozilla\xff/5.0");

    $userAgent = RequestOrigin::userAgent();

    expect(mb_check_encoding($userAgent, 'UTF-8'))->toBeTrue()
        ->and($userAgent)->toStartWith('Mozilla')
        ->and(json_encode($userAgent))->not->toBeFalse();
});

test('a request has its ip address', function () {
    expect(RequestOrigin::ip())->toBe('127.0.0.1');
});

test('the event says when, where and from which device apart from its details', function () {
    Event::fake([AccountEventRecorded::class]);
    $this->travelTo('2026-10-06 14:30:00');
    $this->app['request']->server->set('REMOTE_ADDR', '203.0.113.7');
    $this->app['request']->headers->set('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Safari/537.36');

    Guardian::recordAccountEvent($this->createUser(), AccountEvent::LoginPaused, ['count' => 3]);

    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event): bool => $event->details === ['count' => 3]
        && $event->occurredAt->eq(now())
        && $event->ipAddress === '203.0.113.7'
        && str_contains($event->userAgent, 'Chrome/140.0'));
});

test('a long user agent is cut', function () {
    $this->app['request']->headers->set('User-Agent', str_repeat('a', RequestOrigin::MAX_USER_AGENT_LENGTH + 10));

    expect(RequestOrigin::userAgent())->toBe(str_repeat('a', RequestOrigin::MAX_USER_AGENT_LENGTH));
});

test('a value of the max length in wide characters is kept whole', function () {
    $value = str_repeat('王', 10);

    expect(RequestOrigin::clean($value, 10))->toBe($value)
        ->and(RequestOrigin::clean($value.'王', 9))->toBe(str_repeat('王', 9));
});

test('a value of zero is kept', function () {
    expect(RequestOrigin::clean('0', 10))->toBe('0');
});

test('an empty value is null', function () {
    expect(RequestOrigin::clean('', 10))->toBeNull()
        ->and(RequestOrigin::clean(null, 10))->toBeNull();
});

test('a value cut before a space ends without it', function () {
    expect(RequestOrigin::clean('Mozilla 5.0', 8))->toBe('Mozilla');
});
