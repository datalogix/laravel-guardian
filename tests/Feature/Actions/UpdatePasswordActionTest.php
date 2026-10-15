<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\UpdatePassword;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Events\PasswordChanged;
use Datalogix\Guardian\Exceptions\PasswordChangeException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Fixtures\ProviderlessGuard;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Auth\Events\OtherDeviceLogout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UpdatePasswordActionTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->passwordUpdate()];
    }

    protected function signIn(array $attributes = [])
    {
        $user = $this->createUser(['password' => Hash::make('current-password-123'), ...$attributes]);
        $this->actingAs($user);

        return $user;
    }

    protected function update(string $password = 'new-password-123', string $current = 'current-password-123'): void
    {
        app(UpdatePassword::class)([
            'current_password' => $current,
            'password' => $password,
            'password_confirmation' => $password,
        ]);
    }

    protected function errorsOf(callable $callback): array
    {
        try {
            $callback();
        } catch (ValidationException $exception) {
            return $exception->errors();
        }

        $this->fail('No validation error was thrown.');
    }

    public function test_it_changes_the_password_given_the_current_one(): void
    {
        Event::fake([PasswordChanged::class, OtherDeviceLogout::class]);
        $user = $this->signIn(['remember_token' => 'old-token']);

        $this->update();

        $user = $user->fresh();
        $this->assertTrue(Hash::check('new-password-123', $user->password));
        $this->assertNotSame('old-token', $user->remember_token);
        $this->assertSame($user->getKey(), Guardian::user()->getKey());
        Event::assertDispatched(PasswordChanged::class, fn (PasswordChanged $event) => $event->user->is($user));
        Event::assertDispatched(OtherDeviceLogout::class);
    }

    public function test_it_refuses_a_wrong_current_password(): void
    {
        $user = $this->signIn();

        $errors = $this->errorsOf(fn () => $this->update(current: 'wrong-password'));

        $this->assertArrayHasKey('current_password', $errors);
        $this->assertTrue(Hash::check('current-password-123', $user->fresh()->password));
    }

    public function test_it_refuses_the_current_password_as_the_new_one(): void
    {
        $this->signIn();

        $errors = $this->errorsOf(fn () => $this->update('current-password-123'));

        $this->assertSame([__('The new password must be different from the current one.')], $errors['password']);
    }

    public function test_it_refuses_a_guest(): void
    {
        $this->expectException(PasswordChangeException::class);

        $this->update();
    }

    public function test_wrong_current_passwords_are_rate_limited(): void
    {
        $this->signIn();

        for ($i = 0; $i < Guardian::getPasswordUpdateFeature()->getMaxAttempts(); $i++) {
            $this->errorsOf(fn () => $this->update(current: 'wrong-password'));
        }

        $errors = $this->errorsOf(fn () => $this->update());

        // On the field of the current password, the one the wrong attempts were about.
        $this->assertMatchesRegularExpression('/\\d+ seconds/', $errors['current_password'][0]);
        $this->assertArrayNotHasKey('password', $errors);
    }

    public function test_it_records_the_security_event(): void
    {
        Event::fake([AccountEventRecorded::class]);
        $user = $this->signIn();

        $this->update();

        Event::assertDispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event) => $event->user->is($user)
            && $event->event === AccountEvent::PasswordChanged);
    }

    public function test_the_page_has_its_own_url(): void
    {
        $this->assertSame(url('/account/password'), Guardian::passwordUpdateUrl());
    }

    public function test_a_confirmation_with_a_provider_stands_for_the_current_password(): void
    {
        $user = $this->signIn();
        Guardian::markPasswordConfirmed(via: 'passkey');

        $this->assertSame(['nullable', 'string'], UpdatePassword::rules()['current_password']);

        app(UpdatePassword::class)(['password' => 'new-password-123', 'password_confirmation' => 'new-password-123']);

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
    }

    public function test_a_confirmation_with_a_provider_stands_for_one_change(): void
    {
        $this->signIn();
        Guardian::markPasswordConfirmed(via: 'passkey');

        app(UpdatePassword::class)(['password' => 'new-password-123', 'password_confirmation' => 'new-password-123']);

        $this->assertSame(['required', 'string'], UpdatePassword::rules()['current_password']);
        $this->assertTrue(Guardian::passwordWasRecentlyConfirmed());
    }

    public function test_a_confirmation_with_a_provider_stands_for_the_current_password_only_for_a_few_minutes(): void
    {
        $this->signIn();
        Guardian::markPasswordConfirmed(time() - UpdatePassword::OTHER_CONFIRMATION_SECONDS - 1, 'passkey');

        $this->assertSame('passkey', Guardian::passwordConfirmedVia());
        $this->assertSame(['required', 'string'], UpdatePassword::rules()['current_password']);
    }

    public function test_after_a_confirmation_with_a_provider_the_limit_is_told_under_the_new_password(): void
    {
        $this->signIn();
        Guardian::markPasswordConfirmed(via: 'passkey');

        for ($i = 0; $i <= Guardian::getPasswordUpdateFeature()->getMaxAttempts(); $i++) {
            // The current one again: refused, each attempt counts.
            $errors = $this->errorsOf(fn () => app(UpdatePassword::class)(['password' => 'current-password-123', 'password_confirmation' => 'current-password-123']));
        }

        $this->assertMatchesRegularExpression('/\\d+ seconds/', $errors['password'][0]);
    }

    public function test_a_confirmation_with_the_password_still_asks_for_it(): void
    {
        $this->signIn();
        Guardian::markPasswordConfirmed();

        $errors = $this->errorsOf(fn () => app(UpdatePassword::class)(['password' => 'new-password-123', 'password_confirmation' => 'new-password-123']));

        $this->assertArrayHasKey('current_password', $errors);
        $this->assertSame(['required', 'string'], UpdatePassword::rules()['current_password']);
    }

    public function test_a_confirmation_with_a_provider_stops_counting_once_it_expires(): void
    {
        $this->signIn();
        Guardian::markPasswordConfirmed(time() - config('auth.password_timeout', 10800) - 1, 'passkey');

        $this->assertNull(Guardian::passwordConfirmedVia());
        $this->assertSame(['required', 'string'], UpdatePassword::rules()['current_password']);
    }

    public function test_a_guard_without_a_provider_checks_the_current_password_against_its_hash(): void
    {
        $user = $this->createUser(['password' => Hash::make('current-password-123')]);
        Auth::extend('providerless', fn () => new ProviderlessGuard($user));
        config(['auth.guards.providerless' => ['driver' => 'providerless']]);
        Guardian::setCurrentFortress(Fortress::make()->basic('providerless')->guard('providerless')->passwordUpdate());

        $errors = $this->errorsOf(fn () => $this->update(current: 'wrong-password'));
        $this->assertArrayHasKey('current_password', $errors);

        $this->update();

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
        // No session guard to keep this browser remembered with the new token.
        $this->assertEmpty(Cookie::getQueuedCookies());
    }
}
