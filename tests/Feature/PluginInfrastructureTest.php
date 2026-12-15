<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Events\LoggedIn;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Support\Flow\LoginAttempt;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Datalogix\Guardian\Tests\Fixtures\Plugins\RecordingPlugin;
use Illuminate\Support\Facades\Event;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(RecordingPlugin::make())]);
});

test('without the login page users login on the first fallback page', function () {
    $fortress = Fortress::make()->id('app')
        ->fallbackLoginUrl('sso', fn (): null => null)
        ->fallbackLoginUrl('passkey', fn (Fortress $fortress): string => "https://{$fortress->getId()}.test/passkey");

    expect($fortress->getLoginUrl())->toBe('https://app.test/passkey');
    expect(Fortress::make()->id('app')->getLoginUrl())->toBeNull();
});

test('logging in dispatches logged in with the login', function () {
    Event::fake([LoggedIn::class]);
    $user = $this->createUser();

    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($user, false, 'passkey', details: ['passkey' => 'Laptop']));

    Event::assertDispatched(LoggedIn::class, fn (LoggedIn $event): bool => $event->fortress->getId() === 'default'
        && $event->user->is($user)
        && $event->login->user->is($user)
        && $event->login->method === 'passkey'
        && $event->login->details === ['passkey' => 'Laptop']);
});
