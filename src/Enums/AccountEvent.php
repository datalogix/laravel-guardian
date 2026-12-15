<?php

namespace Datalogix\Guardian\Enums;

use Carbon\CarbonInterval;
use Datalogix\Guardian\Contracts\SecurityEventType;
use Datalogix\Guardian\Enums\Concerns\HasSecurityEventDefaults;
use Datalogix\Guardian\Support\Registries\EventTypes;

enum AccountEvent: string implements SecurityEventType
{
    use HasSecurityEventDefaults;

    case LoggedIn = 'logged_in';

    case LoginFailed = 'login_failed';

    case LockedOut = 'locked_out';

    case LoggedOut = 'logged_out';

    case PasswordChanged = 'password_changed';

    case PasswordReset = 'password_reset';

    case LoggedOutEverywhere = 'logged_out_everywhere';

    /**
     * Recorded right after `locked_out` with `per_account`, when an account is paused. `locked_out` is kept for the
     * history and is recorded for the IP too, and `isSecurityEvent()` reads no details: this case tells the user.
     */
    case LoginPaused = 'login_paused';

    /**
     * Logging out says little and happens often, and the pause after the failures is `locked_out`: they are kept
     * only when asked for.
     */
    public function isKeptByDefault(): bool
    {
        return ! in_array($this, [self::LoggedOut, self::LoginPaused], true);
    }

    public function isFailure(): bool
    {
        return in_array($this, [self::LoginFailed, self::LockedOut], true);
    }

    public function describe(array $details = []): string
    {
        return match ($this) {
            self::LoggedIn => app(EventTypes::class)->describeLogin($details['method'] ?? 'password', $details),
            self::LoginFailed => app(EventTypes::class)->describeFailedLogin($details['method'] ?? 'password', $details),
            self::LockedOut => ($details['per_account'] ?? false)
                ? __('Too many failed attempts on the account: logging in with a password was paused for a while')
                : $this->label(),
            self::LoggedOut => $this->label(),
            self::PasswordChanged => __('Password changed'),
            self::PasswordReset => __('Password reset'),
            self::LoggedOutEverywhere => __('Logged out of every device'),
            self::LoginPaused => __('Logging in with a password was paused'),
        };
    }

    public function isSecurityEvent(): bool
    {
        return in_array($this, [self::PasswordChanged, self::PasswordReset, self::LoggedOutEverywhere, self::LoginPaused], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::LoggedIn => __('Logged in'),
            self::LoginFailed => __('Failed login: wrong password'),
            self::LockedOut => __('Too many failed attempts: logging in was paused for a while'),
            self::LoggedOut => __('Logged out'),
            self::PasswordChanged, self::PasswordReset => __('Your password was changed'),
            self::LoggedOutEverywhere => __('Your account was logged out of every device'),
            self::LoginPaused => __('Logging in to your account was paused'),
        };
    }

    public function lines(array $details = []): array
    {
        return match ($this) {
            self::PasswordChanged => [__('The password of your account was just changed.')],
            self::PasswordReset => [__('The password of your account was just reset.')],
            self::LoggedOutEverywhere => [
                __('Your account was just logged out of every device, and they must log in again.'),
                ...array_map(fn (string $note): string|array => __($note), array_filter((array) ($details['notes'] ?? []), is_string(...))),
            ],
            self::LoginPaused => [
                is_int($details['count'] ?? null) && is_int($details['decay_seconds'] ?? null) && $details['decay_seconds'] > 0
                    ? __('Someone entered a wrong password for your account :count times within :window, so logging in with a password was paused for a while.', [
                        'count' => $details['count'],
                        'window' => CarbonInterval::seconds($details['decay_seconds'])->cascade()->locale(app()->getLocale())->forHumans(),
                    ])
                    : __('Someone entered a wrong password for your account too many times, so logging in with a password was paused for a while.'),
                __('If it was not you, your password was not guessed. Changing it to a strong one you use nowhere else keeps it that way.'),
            ],
            self::LoggedIn, self::LoginFailed, self::LockedOut, self::LoggedOut => [],
        };
    }

    /**
     * An event the application causes, like logging out everywhere, is told by the application itself when it does it.
     */
    public function isNotifiedByDefault(): bool
    {
        return $this->isSecurityEvent() && ! $this->isCausedByApplication();
    }

    public function isCausedByApplication(): bool
    {
        return $this === self::LoggedOutEverywhere;
    }

    public function isRecoverableByPasswordReset(): bool
    {
        return in_array($this, [self::PasswordChanged, self::PasswordReset, self::LoginPaused], true);
    }
}
