<?php

namespace Datalogix\Guardian\Tests\Feature\Enums;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Support\Facades\Lang;

use function Orchestra\Testbench\Pest\defineEnvironment;

// What the core events tell, in the language of the reader: the e-mails and the history of the plugins show it.

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()]);
});

/**
 * @return array<int, AccountEvent>
 */
function securityEvents(): array
{
    return array_values(array_filter(AccountEvent::cases(), fn (AccountEvent $event): bool => $event->isSecurityEvent()));
}

test('each security event has its own label and lines', function (AccountEvent $event, string $label, array $lines) {
    expect($event->label())->toBe($label);
    expect($event->lines())->toBe($lines);
})->with(function (): array {
    $guessed = 'If it was not you, your password was not guessed. Changing it to a strong one you use nowhere else keeps it that way.';

    return [
        'password changed' => [AccountEvent::PasswordChanged, 'Your password was changed', ['The password of your account was just changed.']],
        'password reset' => [AccountEvent::PasswordReset, 'Your password was changed', ['The password of your account was just reset.']],
        'logged out everywhere' => [AccountEvent::LoggedOutEverywhere, 'Your account was logged out of every device', ['Your account was just logged out of every device, and they must log in again.']],
        'login paused' => [AccountEvent::LoginPaused, 'Logging in to your account was paused', ['Someone entered a wrong password for your account too many times, so logging in with a password was paused for a while.', $guessed]],
    ];
});

test('the history tells the security events apart from their e-mails', function () {
    expect(array_combine(
        array_map(fn (AccountEvent $event) => $event->value, securityEvents()),
        array_map(fn (AccountEvent $event): string => $event->describe(), securityEvents()),
    ))->toBe([
        'password_changed' => 'Password changed',
        'password_reset' => 'Password reset',
        'logged_out_everywhere' => 'Logged out of every device',
        'login_paused' => 'Logging in with a password was paused',
    ]);
});

test('the pause tells only the count of its details', function () {
    $lines = AccountEvent::LoginPaused->lines(['count' => 4, 'decay_seconds' => 3600, 'ip' => '127.0.0.1', 'device' => ['browser' => 'Firefox']]);

    expect($lines[0])->toBe('Someone entered a wrong password for your account 4 times within 1 hour, so logging in with a password was paused for a while.');
});

test('the pause tells its window in the language of the reader', function () {
    app()->setLocale('pt_BR');

    $lines = AccountEvent::LoginPaused->lines(['count' => 3, 'decay_seconds' => 1800]);

    expect($lines[0])->toContain(' 3 vezes em 30 minutos,');
});

test('a pause without its count or window is told without numbers', function () {
    $expected = 'Someone entered a wrong password for your account too many times, so logging in with a password was paused for a while.';

    expect(AccountEvent::LoginPaused->lines([])[0])->toBe($expected);
    expect(AccountEvent::LoginPaused->lines(['count' => 4])[0])->toBe($expected);
    expect(AccountEvent::LoginPaused->lines(['count' => [1], 'decay_seconds' => 60])[0])->toBe($expected);
    expect(AccountEvent::LoginPaused->lines(['count' => 3, 'decay_seconds' => 0])[0])->toBe($expected);
    expect(AccountEvent::LoginPaused->lines(['count' => 3, 'decay_seconds' => 'abc'])[0])->toBe($expected);
});

test('a single note is told too', function () {
    expect(AccountEvent::LoggedOutEverywhere->lines(['notes' => 'Ended by support.'])[1])->toBe('Ended by support.');
});

test('the notes are told in the language of the reader', function () {
    Lang::addLines(['*.Ended by support' => 'Encerrado pelo suporte'], 'pt_BR');
    app()->setLocale('pt_BR');

    expect(AccountEvent::LoggedOutEverywhere->lines(['notes' => 'Ended by support'])[1])->toBe('Encerrado pelo suporte');
});

test('notes that are not strings are left out', function () {
    $lines = AccountEvent::LoggedOutEverywhere->lines(['notes' => ['Ended by support.', ['nested'], 5]]);

    expect($lines)->toHaveCount(2);
    expect($lines[1])->toBe('Ended by support.');
});

test('a pause of the account is told apart from one of the ip', function () {
    expect(AccountEvent::LockedOut->describe(['per_account' => true]))->toBe('Too many failed attempts on the account: logging in with a password was paused for a while');
    expect(AccountEvent::LockedOut->describe())->toBe('Too many failed attempts: logging in was paused for a while');
});

test('the other core events answer neutrally', function () {
    $others = array_filter(AccountEvent::cases(), fn (AccountEvent $event): bool => ! $event->isSecurityEvent());

    expect($others)->not->toBeEmpty();

    foreach ($others as $event) {
        expect($event->label())->toBe($event->describe(), $event->value);
        expect($event->lines([]))->toBe([], $event->value);
        expect($event->isNotifiedByDefault())->toBeFalse($event->value);
    }
});

test('the core events have no action of their own', function () {
    foreach (AccountEvent::cases() as $event) {
        expect($event->action([], Guardian::getCurrentOrDefaultFortress()))->toBeNull($event->value);
    }
});
