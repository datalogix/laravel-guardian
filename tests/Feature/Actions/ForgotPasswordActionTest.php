<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Closure;
use Datalogix\Guardian\Actions\ForgotPassword;
use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Exceptions\PasswordResetException;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\RecordingTimebox;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Defer\DeferredCallback;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Timebox;
use Mockery;

it('sends a reset link and dispatches an event', function () {
    Notification::fake();
    Event::fake([PasswordResetLinkSent::class]);

    $user = $this->createUser();

    $status = app(ForgotPassword::class)(['identifier' => $user->email]);

    expect($status)->toBe(ForgotPassword::GENERIC_STATUS);
    Notification::assertSentTo($user, ResetPasswordNotification::class);
    Event::assertDispatched(PasswordResetLinkSent::class);
});

test('the link is sent after the response so existing accounts take no longer', function () {
    $this->withDefer();
    Notification::fake();

    $user = $this->createUser();

    app(ForgotPassword::class)(['identifier' => $user->email]);

    Notification::assertNothingSent();

    app(DeferredCallbackCollection::class)->invoke();

    Notification::assertSentTo($user, ResetPasswordNotification::class);
});

test('the link is sent even when the response is an error', function () {
    $this->withDefer();
    Notification::fake();

    $user = $this->createUser();

    app(ForgotPassword::class)(['identifier' => $user->email]);

    // What InvokeDeferredCallbacks runs after a response of 400 or more.
    app(DeferredCallbackCollection::class)->invokeWhen(fn (DeferredCallback $callback): bool => $callback->always);

    Notification::assertSentTo($user, ResetPasswordNotification::class);
});

test('the emailed link is a signed url to the reset page of the fortress', function () {
    Notification::fake();

    $user = $this->createUser();

    app(ForgotPassword::class)(['identifier' => $user->email]);

    Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($user): bool {
        $request = Request::create($notification->toMail($user)->actionUrl);

        expect(URL::hasValidSignature($request))->toBeTrue();
        expect($request->query('identifier'))->toBe($user->email);
        expect($request->path())->toEndWith('/'.$notification->token);

        return true;
    });
});

it('silently returns for users who cannot access the fortress', function () {
    Notification::fake();

    $user = $this->createUser(['can_access' => false]);

    $status = app(ForgotPassword::class)(['identifier' => $user->email]);

    expect($status)->toBe(ForgotPassword::GENERIC_STATUS);
    expect(DB::table('password_reset_tokens')->count())->toBe(0);
    Notification::assertNothingSent();
});

test('an identifier without a link hashes like the token of a known one', function (Closure $identifier) {
    $identifier = $identifier();
    Hash::swap(Mockery::mock(app('hash'))->shouldReceive('make')->once()->passthru()->getMock());

    app(ForgotPassword::class)(['identifier' => $identifier]);
})->with([
    'unknown' => [fn (): string => 'nobody@example.com'],
    'of a user kept out of the fortress' => [fn (): string => test()->createUser(['can_access' => false])->email],
]);

test('an unknown identifier never reaches the broker', function () {
    $broker = Mockery::mock(Password::broker())->makePartial();
    $broker->shouldNotReceive('sendResetLink');
    Password::shouldReceive('broker')->andReturn($broker);

    app(ForgotPassword::class)(['identifier' => 'nobody@example.com']);
});

test('a link asked for moments ago adds no hash after the brokers timebox', function () {
    Notification::fake();

    $user = $this->createUser();
    app(ForgotPassword::class)(['identifier' => $user->email]);

    Hash::swap(Mockery::mock(app('hash'))->shouldNotReceive('make')->getMock());

    app(ForgotPassword::class)(['identifier' => $user->email]);
});

it('is rate limited', function () {
    Notification::fake();

    $user = $this->createUser();
    $maxAttempts = Guardian::getForgotPasswordFeature()->getMaxAttempts();

    for ($i = 0; $i < $maxAttempts; $i++) {
        app(ForgotPassword::class)(['identifier' => $user->email]);
    }

    $this->expectRateLimited(PasswordResetException::class);

    app(ForgotPassword::class)(['identifier' => $user->email]);
});

test('rules validate the identifier', function () {
    expect(ForgotPassword::rules())->toBe(['identifier' => Identifier::Email->rules()]);
});

it('answers the same whether or not the account exists', function () {
    Notification::fake();

    $user = $this->createUser();
    $action = app(ForgotPassword::class);

    $known = $action(['identifier' => $user->email]);
    $throttledByTheBroker = $action(['identifier' => $user->email]);
    $unknown = $action(['identifier' => 'nobody@example.com']);

    expect($known)->toBe(ForgotPassword::GENERIC_STATUS);
    expect($throttledByTheBroker)->toBe($known);
    expect($unknown)->toBe($known);
    Notification::assertSentToTimes($user, ResetPasswordNotification::class, 1);
});

test('every answer takes the time of the timebox', function () {
    Notification::fake();
    config(['auth.timebox_duration' => 123456]);
    $timebox = new RecordingTimebox;
    $this->app->instance(Timebox::class, $timebox);

    $user = $this->createUser();
    app(ForgotPassword::class)(['identifier' => $user->email]);
    app(ForgotPassword::class)(['identifier' => 'nobody@example.com']);

    expect($timebox->microseconds)->toBe([123456, 123456]);
});

it('limits the attempts of an ip across different identifiers', function () {
    Notification::fake();

    $limit = Guardian::getForgotPasswordFeature()->getMaxAttempts() * ForgotPassword::IP_ATTEMPTS_MULTIPLIER;

    for ($i = 0; $i < $limit; $i++) {
        expect(app(ForgotPassword::class)(['identifier' => "someone{$i}@example.com"]))->toBe(ForgotPassword::GENERIC_STATUS);
    }

    $this->expectRateLimited(PasswordResetException::class);

    app(ForgotPassword::class)(['identifier' => 'one-more@example.com']);
});
