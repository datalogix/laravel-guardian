<?php

namespace Datalogix\Guardian\Tests\Unit\Enums;

use Datalogix\Guardian\Enums\AccountEvent;

test('the events that happen often or repeat another are not kept by default', function () {
    $notKept = array_values(array_filter(AccountEvent::cases(), fn (AccountEvent $event): bool => ! $event->isKeptByDefault()));

    expect($notKept)->toBe([AccountEvent::LoggedOut, AccountEvent::LoginPaused]);
});

test('only what changes the security of the account is a security event', function () {
    $security = array_values(array_filter(AccountEvent::cases(), fn (AccountEvent $event): bool => $event->isSecurityEvent()));

    expect($security)->toBe([AccountEvent::PasswordChanged, AccountEvent::PasswordReset, AccountEvent::LoggedOutEverywhere, AccountEvent::LoginPaused]);
});

test('only a failed login and the pause after it are failures', function () {
    $failures = array_values(array_filter(AccountEvent::cases(), fn (AccountEvent $event): bool => $event->isFailure()));

    expect($failures)->toBe([AccountEvent::LoginFailed, AccountEvent::LockedOut]);
});

test('only the security events the application does not cause are sent by default', function () {
    $sent = array_values(array_filter(AccountEvent::cases(), fn (AccountEvent $event): bool => $event->isNotifiedByDefault()));

    expect($sent)->toBe([AccountEvent::PasswordChanged, AccountEvent::PasswordReset, AccountEvent::LoginPaused]);
});

test('only logging out everywhere is caused by the application', function () {
    $caused = array_values(array_filter(AccountEvent::cases(), fn (AccountEvent $event): bool => $event->isCausedByApplication()));

    expect($caused)->toBe([AccountEvent::LoggedOutEverywhere]);
});

test('only the password changes and the pause are undone by resetting the password', function () {
    $recoverable = array_values(array_filter(AccountEvent::cases(), fn (AccountEvent $event): bool => $event->isRecoverableByPasswordReset()));

    expect($recoverable)->toBe([AccountEvent::PasswordChanged, AccountEvent::PasswordReset, AccountEvent::LoginPaused]);
});
