<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\Concerns\SavesNewPassword;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Events\PasswordChanged;
use Datalogix\Guardian\Events\RevokingAccess;
use Datalogix\Guardian\Exceptions\PasswordChangeException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\Actions\ChangePassword;
use Datalogix\Guardian\Testing\Fixtures\ProviderlessGuard;
use Datalogix\Guardian\Testing\Fixtures\User;
use Datalogix\Guardian\Tests\Fixtures\Users\PlainPasswordUser;
use Illuminate\Auth\Events\OtherDeviceLogout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

use function Orchestra\Testbench\Pest\defineEnvironment;

// Saving a new password from a plugin or the application, with `SavesNewPassword`.

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()]);
});

test('the current password is refused and nothing happens', function () {
    Event::fake([PasswordChanged::class, AccountEventRecorded::class, RevokingAccess::class, OtherDeviceLogout::class]);
    $user = $this->createUser(['password' => Hash::make('the-same-password'), 'remember_token' => 'old-token']);

    try {
        app(ChangePassword::class)($user, 'the-same-password');
        $this->fail('The current password was saved again.');
    } catch (PasswordChangeException $exception) {
        expect($exception->errors())->toEqual(PasswordChangeException::samePassword()->errors());
    }

    expect($user->fresh()->remember_token)->toBe('old-token');
    Event::assertNotDispatched(PasswordChanged::class);
    Event::assertNotDispatched(AccountEventRecorded::class);
    Event::assertNotDispatched(RevokingAccess::class);
    Event::assertNotDispatched(OtherDeviceLogout::class);
});

/**
 * Logged in with "remember me": the request carries its cookie.
 */
function rememberedAs(User $user): void
{
    $guard = app('auth')->guard();
    $guard->login($user, remember: true);
    request()->cookies->set($guard->getRecallerName(), 'the cookie of this browser');
    Cookie::flushQueuedCookies();
}

test('the logged in browser keeps its remember me', function () {
    $user = $this->createUser(['password' => Hash::make('old-password')]);
    rememberedAs($user);

    app(ChangePassword::class)($user, 'A-new-password-1');

    $cookie = collect(Cookie::getQueuedCookies())->first(fn ($cookie): bool => str_starts_with($cookie->getName(), 'remember_'));
    expect(Hash::check('A-new-password-1', $user->fresh()->password))->toBeTrue();
    expect($cookie->getValue())->toContain($user->fresh()->getRememberToken());
});

test('a new password is told and ends the other access', function () {
    Event::fake([PasswordChanged::class, AccountEventRecorded::class, RevokingAccess::class, OtherDeviceLogout::class]);
    $user = $this->createUser(['password' => Hash::make('old-password'), 'remember_token' => 'old-token']);

    app(ChangePassword::class)($user, 'A-new-password-1');

    expect($user->fresh()->remember_token)->not->toBe('old-token');
    Event::assertDispatched(PasswordChanged::class, fn (PasswordChanged $event): bool => $event->user->is($user) && $event->fortress === Guardian::getDefaultFortress());
    Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event): bool => $event->type === AccountEvent::PasswordChanged);
    Event::assertDispatched(RevokingAccess::class, fn (RevokingAccess $event): bool => ! $event->everywhere);
    Event::assertDispatched(OtherDeviceLogout::class);
});

test('the session changing it stays logged in', function () {
    $user = $this->createUser(['password' => Hash::make('old-password')]);
    $this->actingAs($user);

    app(ChangePassword::class)($user, 'A-new-password-1');

    // What AuthenticateSession compares: kept with the new hash, the session is not logged out.
    expect(session('password_hash_web'))->toBe($this->app['auth']->guard()->hashPasswordForCookie($user->fresh()->getAuthPassword()));
    expect(collect(Cookie::getQueuedCookies())->first(fn ($cookie): bool => str_starts_with($cookie->getName(), 'remember_')))->toBeNull();
});

test('a guard without a provider saves it without a remember me cookie', function () {
    $user = $this->createUser(['password' => Hash::make('old-password')]);
    Auth::extend('providerless', fn (): ProviderlessGuard => new ProviderlessGuard($user));
    config(['auth.guards.providerless' => ['driver' => 'providerless']]);
    Guardian::setCurrentFortress(Fortress::make()->basic('providerless')->guard('providerless'));
    Cookie::flushQueuedCookies();

    app(ChangePassword::class)($user, 'A-new-password-1');

    expect(Hash::check('A-new-password-1', $user->fresh()->password))->toBeTrue();
    expect(Cookie::getQueuedCookies())->toBeEmpty();
    // Without hashPasswordForCookie(), the session keeps the hash as it is.
    expect(session('password_hash_providerless'))->toBe($user->fresh()->getAuthPassword());
});

test('the remember me of another user is left alone', function () {
    rememberedAs($this->createUser());

    app(ChangePassword::class)($this->createUser(['password' => Hash::make('old-password')]), 'A-new-password-1');

    expect(collect(Cookie::getQueuedCookies())->first(fn ($cookie): bool => str_starts_with($cookie->getName(), 'remember_')))->toBeNull();
});

test('a plugin refuses a new password', function () {
    $user = $this->createUser(['password' => Hash::make('secret123')]);
    Guardian::getDefaultFortress()->savingPassword('refuses', fn (): never => throw ValidationException::withMessages(['password' => 'Refused.']));
    $this->actingAs($user);

    try {
        app(ChangePassword::class)($user, 'Refused-password-1');
        $this->fail('The password was not refused.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toBe(['password' => ['Refused.']]);
    }

    expect(Hash::check('secret123', $user->fresh()->password))->toBeTrue();
});

test('a plugin saves columns with the new password', function () {
    $user = $this->createUser(['password' => Hash::make('secret123')]);
    $reasons = [];
    Guardian::getDefaultFortress()->savingPassword('reasons', function (Model $user, string $password, string $reason) use (&$reasons): array {
        $reasons[] = $reason;

        return ['name' => 'Renamed'];
    });
    $this->actingAs($user);

    app(ChangePassword::class)($user, 'Chosen-password-1');

    expect($user->fresh()->name)->toBe('Renamed');
    expect($reasons)->toBe(['change']);
});

test('a column a plugin returns does not replace the new password', function () {
    // Without the "hashed" cast, a password column returned by the hook would be stored as it is.
    $user = PlainPasswordUser::query()->findOrFail($this->createUser(['password' => Hash::make('secret123')])->getKey());
    Guardian::getDefaultFortress()->savingPassword('password', fn (): array => ['password' => 'from-the-plugin']);
    $this->actingAs($user);

    app(ChangePassword::class)($user, 'Chosen-password-1');

    $saved = $user->fresh()->password;
    expect($saved)->not->toBe('from-the-plugin');
    expect(Hash::check('Chosen-password-1', $saved))->toBeTrue();
});

test('a plugin sees the previous password in the transaction saving the new one', function () {
    $user = $this->createUser(['password' => Hash::make('secret123')]);
    $outside = DB::transactionLevel();
    $seen = null;
    Guardian::getDefaultFortress()->savingPassword('seen', function (Model $user) use (&$seen): array {
        $seen = [DB::transactionLevel(), Hash::check('secret123', $user->password)];

        return [];
    });

    app(ChangePassword::class)($user, 'Chosen-password-1');

    expect($seen)->toBe([$outside + 1, true]);
});

test('a plugin saves a new password with a reason of its own', function () {
    $user = $this->createUser(['password' => Hash::make('secret123')]);
    $reason = null;
    Guardian::getDefaultFortress()->savingPassword('reasons', function (Model $user, string $password, string $given) use (&$reason): array {
        $reason = $given;

        return [];
    });
    $expiredPassword = new class
    {
        use SavesNewPassword;

        public function __invoke(Model $user, string $password): void
        {
            $this->saveNewPassword($user, $password, reason: 'expired');
        }
    };

    $expiredPassword($user, 'Chosen-password-1');

    expect($reason)->toBe('expired');
    expect(Hash::check('Chosen-password-1', $user->fresh()->password))->toBeTrue();
});
