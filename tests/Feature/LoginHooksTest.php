<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Events\LoggedIn;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Flow\LoginAttempt;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Datalogix\Guardian\Testing\Fixtures\Steps\AcceptTermsStep;
use Illuminate\Support\Facades\Event;
use RuntimeException;

test('the details of a login are recorded with it', function () {
    Event::fake([AccountEventRecorded::class]);
    $user = $this->createUser();

    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($user, false, 'passkey', details: ['passkey' => 'Laptop']));

    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event): bool => $event->type === AccountEvent::LoggedIn
        && $event->details === ['method' => 'passkey', 'passkey' => 'Laptop']);
});

test('plugins add details to the logged in event', function () {
    Event::fake([AccountEventRecorded::class]);
    $user = $this->createUser();

    Guardian::getDefaultFortress()
        ->loginDetails('plan', fn (LoginAttempt $login): array => ['plan' => 'free', 'user' => $login->user->getKey()])
        ->loginDetails('device', fn (): array => ['new_device' => false]);

    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($user, false, 'password'));

    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event): bool => $event->type === AccountEvent::LoggedIn
        && $event->details === ['method' => 'password', 'plan' => 'free', 'user' => $user->getKey(), 'new_device' => false]);
});

test('no detail replaces the method of the login', function () {
    Event::fake([AccountEventRecorded::class]);
    $user = $this->createUser();

    Guardian::getDefaultFortress()->loginDetails('plan', fn (): array => ['method' => 'link']);

    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($user, false, 'password', details: ['method' => 'passkey']));

    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event): bool => $event->type === AccountEvent::LoggedIn
        && $event->details === ['method' => 'password']);
});

test('details given again under the same name take the place of the first', function () {
    $fortress = Guardian::getDefaultFortress()
        ->loginDetails('plan', fn (): array => ['plan' => 'free'])
        ->loginDetails('plan', fn (): array => ['plan' => 'pro']);

    expect(array_keys($fortress->getLoginDetails()))->toBe(['plan']);
    expect($fortress->getLoginDetails()['plan'](new LoginAttempt($this->createUser())))->toBe(['plan' => 'pro']);
});

test('a detail without a value is left out', function () {
    Event::fake([AccountEventRecorded::class]);
    $user = $this->createUser();

    Guardian::getDefaultFortress()->loginDetails('plan', fn (): array => ['plan' => null, 'seats' => 3]);

    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($user));

    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event): bool => $event->type === AccountEvent::LoggedIn
        && $event->details === ['method' => 'password', 'seats' => 3]);
});

test('what plugins know of the login joins the context given on logging in', function () {
    $seen = [];
    $user = $this->createUser();
    Event::listen(LoggedIn::class, function (LoggedIn $event) use (&$seen): void {
        $seen['event'] = $event->login->context;
    });

    Guardian::getDefaultFortress()
        ->loginContext('device', function (LoginAttempt $login) use (&$seen): array {
            $seen['authenticated'] = Guardian::isAuthenticated();

            return ['new_device' => true];
        })
        ->loginContext('plan', fn (LoginAttempt $login): array => ['seats' => $login->context['new_device'] ? 1 : 0])
        ->loginDetails('device', function (LoginAttempt $login) use (&$seen): array {
            $seen['details'] = $login->context;

            return [];
        })
        ->afterLogin('context', function (LoginAttempt $login) use (&$seen): void {
            $seen['after'] = $login->context;
        });

    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($user, context: ['plan' => 'pro', 'new_device' => 'told by the caller']));

    $context = ['plan' => 'pro', 'new_device' => true, 'seats' => 1];
    expect($seen)->toBe(['authenticated' => true, 'details' => $context, 'event' => $context, 'after' => $context]);
});

test('context given again under the same name takes the place of the first', function () {
    $fortress = Guardian::getDefaultFortress()
        ->loginContext('plan', fn (): array => ['plan' => 'free'])
        ->loginContext('plan', fn (): array => ['plan' => 'pro']);

    expect(array_keys($fortress->getLoginContext()))->toBe(['plan']);
    expect($fortress->getLoginContext()['plan'](new LoginAttempt($this->createUser()), $fortress))->toBe(['plan' => 'pro']);
});

test('the callbacks get how the user logged in', function () {
    $calls = [];
    $user = $this->createUser();

    Guardian::getDefaultFortress()
        ->beforeLogin('calls', function (LoginAttempt $login) use (&$calls): void {
            $calls[] = ['before', Guardian::isAuthenticated(), $login->method, $login->context, $login->details];
        })
        ->afterLogin('calls', function (LoginAttempt $login) use (&$calls): void {
            $calls[] = ['after', Guardian::isAuthenticated(), $login->user->getKey(), $login->remember];
        });

    $flow = app(PostAuthenticationFlow::class);
    $flow->handle(new LoginAttempt($user, true, 'passkey', ['plan' => 'pro'], ['source' => 'newsletter']));

    expect($calls)->toBe([
        ['before', false, 'passkey', ['plan' => 'pro'], ['source' => 'newsletter']],
        ['after', true, $user->getKey(), true],
    ]);
});

test('the details of a step passed later reach the callbacks', function () {
    $details = null;
    Guardian::getDefaultFortress()->afterLogin('details', function (LoginAttempt $login) use (&$details): void {
        $details = [$login->method, $login->details];
    });

    $flow = app(PostAuthenticationFlow::class);
    $user = $this->createUser(['name' => 'Needs Terms']);
    Guardian::getDefaultFortress()->authenticationStep('terms', AcceptTermsStep::class);

    $flow->handle(new LoginAttempt($user, method: 'passkey'));
    $flow->complete('terms', $user, ['terms' => 'accepted']);

    expect($details)->toBe(['passkey', ['terms' => 'accepted']]);
});

test('an exception before logging in keeps the user out', function () {
    Guardian::getDefaultFortress()->beforeLogin('not-today', fn (): never => throw new RuntimeException('not today'));

    expect(fn () => app(PostAuthenticationFlow::class)->handle(new LoginAttempt($this->createUser())))
        ->toThrow(fn (RuntimeException $exception) => expect($exception->getMessage())->toBe('not today'));

    expect(Guardian::isAuthenticated())->toBeFalse();
});

test('an exception after logging in comes after logged in is dispatched', function () {
    Event::fake([LoggedIn::class]);
    Guardian::getDefaultFortress()->afterLogin('broken', fn (): never => throw new RuntimeException('broken'));
    $user = $this->createUser();

    expect(fn () => app(PostAuthenticationFlow::class)->handle(new LoginAttempt($user)))
        ->toThrow(fn (RuntimeException $exception) => expect($exception->getMessage())->toBe('broken'));

    $this->assertAuthenticatedAs($user);
    Event::assertDispatched(LoggedIn::class, fn (LoggedIn $event) => $event->user->is($user));
});
