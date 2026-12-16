<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Closure;
use Datalogix\Guardian\Actions\SendVerificationEmail;
use Datalogix\Guardian\Exceptions\EmailVerificationConfigurationException;
use Datalogix\Guardian\Exceptions\EmailVerificationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\User;
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Notification;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()]);
});

it('sends the verification notification for unverified users', function () {
    Notification::fake();

    $user = $this->createUser(['email_verified_at' => null]);

    $result = app(SendVerificationEmail::class)($user);

    expect($result)->toBeTrue();
    Notification::assertSentTo($user, VerifyEmail::class);
});

it('does nothing', function (Closure $makeUser) {
    Notification::fake();

    $user = $makeUser();

    $result = app(SendVerificationEmail::class)($user);

    expect($result)->toBeFalse();
    Notification::assertNothingSent();
})->with([
    'for already verified users' => [fn (): User => test()->createUser(['email_verified_at' => now()])],
    'when email verification is not enabled' => [function (): User {
        Guardian::getVerifyEmailFeature()->configure(routeAction: false);

        return test()->createUser(['email_verified_at' => null]);
    }],
]);

it('does nothing for a user that does not implement must verify email', function () {
    $user = new class extends Model
    {
        protected $table = 'users';

        protected $guarded = [];
    };
    $user->forceFill(['name' => 'X', 'email' => 'plain@example.com', 'password' => 'x'])->save();

    $result = app(SendVerificationEmail::class)($user);

    expect($result)->toBeFalse();
});

it('throws for a must verify email user without the notifiable trait', function () {
    $user = new class extends Model implements \Illuminate\Contracts\Auth\MustVerifyEmail
    {
        use MustVerifyEmail;

        protected $table = 'users';

        protected $guarded = [];
    };
    $user->forceFill(['name' => 'X', 'email' => 'noverify@example.com', 'password' => 'x'])->save();

    expect(fn () => app(SendVerificationEmail::class)($user))
        ->toThrow(EmailVerificationConfigurationException::class, EmailVerificationConfigurationException::notNotifiable($user::class)->getMessage());
});

test('the limit follows the user whatever the ip', function () {
    Notification::fake();
    $user = $this->createUser(['email_verified_at' => null]);

    for ($i = 0; $i < Guardian::getEmailVerificationPromptFeature()->getMaxAttempts(); $i++) {
        app(SendVerificationEmail::class)($user);
    }

    $this->app['request']->server->set('REMOTE_ADDR', '10.0.0.9');

    expect(fn () => app(SendVerificationEmail::class)($user))->toThrow(EmailVerificationException::class);
});

test('a call with nothing to send uses none of the attempts', function () {
    Notification::fake();
    $user = $this->createUser(['email_verified_at' => now()]);

    for ($i = 0; $i < Guardian::getEmailVerificationPromptFeature()->getMaxAttempts(); $i++) {
        app(SendVerificationEmail::class)($user);
    }

    $user->forceFill(['email_verified_at' => null])->save();

    expect(app(SendVerificationEmail::class)($user))->toBeTrue();
    Notification::assertSentTo($user, VerifyEmail::class);
});

test('the e-mail is sent at most 10 times an hour, over many minutes', function () {
    Notification::fake();
    $user = $this->createUser(['email_verified_at' => null]);

    for ($i = 0; $i < 10; $i++) {
        expect(app(SendVerificationEmail::class)($user))->toBeTrue();
        $this->travel(61)->seconds();
    }

    expect(fn () => app(SendVerificationEmail::class)($user))
        ->toThrow(fn (EmailVerificationException $exception) => expect($exception->seconds)->toBeGreaterThan(60));

    Notification::assertSentToTimes($user, VerifyEmail::class, 10);

    $this->travel(1)->hours();

    expect(app(SendVerificationEmail::class)($user))->toBeTrue();
});

test('the attempts refused within a minute do not count toward the hour', function () {
    Notification::fake();
    $user = $this->createUser(['email_verified_at' => null]);

    for ($minute = 0; $minute < 2; $minute++) {
        for ($i = 0; $i < 8; $i++) {
            rescue(fn () => app(SendVerificationEmail::class)($user), report: false);
        }

        $this->travel(61)->seconds();
    }

    // 5 a minute were sent: the hour still has room.
    Notification::assertSentToTimes($user, VerifyEmail::class, 10);
});

test('the limit of an hour is configured or turned off', function (int|false $perHour, int $sent) {
    Guardian::getDefaultFortress()->emailVerification(promptMaxAttemptsPerHour: $perHour);
    Notification::fake();
    $user = $this->createUser(['email_verified_at' => null]);

    for ($i = 0; $i < 12; $i++) {
        rescue(fn () => app(SendVerificationEmail::class)($user), report: false);
        $this->travel(61)->seconds();
    }

    Notification::assertSentToTimes($user, VerifyEmail::class, $sent);
})->with([
    'lower' => [3, 3],
    'off' => [false, 12],
    'below 1, off' => [0, 12],
]);
