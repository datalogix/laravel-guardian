<?php

namespace Datalogix\Guardian\Enums;

use Datalogix\Guardian\Contracts\SecurityEventType;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Support\EventTypes;

enum AccountEvent: string implements SecurityEventType
{
    case LoginSucceeded = 'login_succeeded';

    case LoginFailed = 'login_failed';

    case LockedOut = 'locked_out';

    case Logout = 'logout';

    case PasswordChanged = 'password_changed';

    case PasswordReset = 'password_reset';

    case SignedOutEverywhere = 'signed_out_everywhere';

    case LoginFailures = 'login_failures';

    /**
     * Signing out says little and happens often, and the pause after the failures is `locked_out`: they are kept
     * only when asked for.
     */
    public function isKeptByDefault(): bool
    {
        return ! in_array($this, [self::Logout, self::LoginFailures], true);
    }

    public function isFailure(): bool
    {
        return in_array($this, [self::LoginFailed, self::LockedOut], true);
    }

    public function describe(array $details = []): string
    {
        return match ($this) {
            self::LoginSucceeded => app(EventTypes::class)->describeSignIn($details['method'] ?? 'password', $details),
            self::LoginFailed => __('Failed sign-in: wrong password'),
            self::LockedOut => ($details['account'] ?? false)
                ? __('Too many failed attempts on the account: signing in with a password was paused for an hour')
                : __('Too many failed attempts: signing in was blocked for a while'),
            self::Logout => __('Signed out'),
            default => $this->label(),
        };
    }

    public function isSecurityEvent(): bool
    {
        return in_array($this, [self::PasswordChanged, self::PasswordReset, self::SignedOutEverywhere, self::LoginFailures], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::PasswordChanged, self::PasswordReset => __('Your password was changed'),
            self::SignedOutEverywhere => __('Your account was signed out of every device'),
            self::LoginFailures => __('Signing in to your account was paused'),
            default => $this->describe(),
        };
    }

    public function lines(array $details = []): array
    {
        return match ($this) {
            self::PasswordChanged => [__('The password of your account was just changed.')],
            self::PasswordReset => [__('The password of your account was just reset.')],
            self::SignedOutEverywhere => [
                __('Your account was just signed out of every device, and they must sign in again.'),
                ...array_map(fn (string $note) => __($note), (array) ($details['notes'] ?? [])),
            ],
            self::LoginFailures => [
                __('Someone entered a wrong password for your account :count times within an hour, so signing in with a password was paused for a while.', $details),
                __('If it was not you, your password was not guessed. Changing it to a strong one you use nowhere else keeps it that way.'),
            ],
            default => [],
        };
    }

    /**
     * The application tells of what it does itself.
     */
    public function isSentByDefault(): bool
    {
        return $this->isSecurityEvent() && $this !== self::SignedOutEverywhere;
    }

    public function isCausedByTheApplication(): bool
    {
        return $this === self::SignedOutEverywhere;
    }

    public function isUndoneByResettingThePassword(): bool
    {
        return true;
    }

    public function action(array $details, Fortress $fortress): ?array
    {
        return null;
    }
}
