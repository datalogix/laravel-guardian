<?php

namespace Datalogix\Guardian\Actions\Concerns;

use Datalogix\Guardian\Contracts\AccountEventType;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\PasswordChanged;
use Datalogix\Guardian\Events\RevokingAccess;
use Datalogix\Guardian\Exceptions\PasswordChangeException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Database\UserAttributes;
use Datalogix\Guardian\Support\Session\RememberedBrowser;
use Illuminate\Auth\Events\OtherDeviceLogout;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait SavesNewPassword
{
    /**
     * @param  string  $reason  What the `savingPassword()` hooks get: `change`, or one of a plugin.
     *
     * @throws PasswordChangeException When the password is the current one.
     * @throws ValidationException When a rule of another fortress of the user refuses it.
     */
    protected function saveNewPassword(Model&Authenticatable $user, string $password, string $reason = 'change'): void
    {
        if (Hash::check($password, $user->getAuthPassword())) {
            throw PasswordChangeException::samePassword();
        }

        $fortress = Guardian::getCurrentOrDefaultFortress();
        $fortresses = $this->validateNewPassword($user, $password, $fortress);

        $fortress->wrapInDatabaseTransaction(fn () => $this->storePassword($user, $password, reason: $reason, fortresses: $fortresses));

        // The new remember token logs the other browsers out: this one, if remembered, gets a cookie with it. Like
        // Laravel's logoutOtherDevices(), without hashing the password a second time.
        RememberedBrowser::keep($user);
        event(new OtherDeviceLogout($fortress->getGuard(), $user));

        // This session keeps the new hash, so AuthenticateSession does not log it out.
        $fortress->storeSessionPasswordHash($user);

        $this->completePasswordChange($user, AccountEvent::PasswordChanged, $fortress);
    }

    /**
     * Once the new password is saved: whoever knew the previous one loses access (`RevokingAccess`), then
     * `PasswordChanged` and the account event `$type` tell of it. In `$fortress`, the current one by default.
     */
    protected function completePasswordChange(Model&Authenticatable $user, AccountEventType $type, ?Fortress $fortress = null): void
    {
        $fortress ??= Guardian::getCurrentOrDefaultFortress();

        $this->revokeOtherAccess($user, $fortress);

        event(new PasswordChanged($fortress, $user));
        $fortress->recordAccountEvent($user, $type);
    }

    /**
     * Before the transaction: the rules of the other fortresses, which may take time (like a lookup of leaked
     * passwords), keep no transaction open. The fortresses of the user are given back for `storePassword()`, `$fortress`
     * (the current one by default) first.
     *
     * @return array<int, Fortress>
     *
     * @throws ValidationException When a rule of another fortress of the user refuses the password.
     */
    protected function validateNewPassword(Model&Authenticatable $user, string $password, ?Fortress $fortress = null): array
    {
        $fortresses = $this->fortressesOf($user, $fortress ?? Guardian::getCurrentOrDefaultFortress());

        $this->validateForOtherFortresses($fortresses, $password);

        return $fortresses;
    }

    /**
     * Call it inside `Guardian::wrapInDatabaseTransaction()`: the plugins may refuse the password, or keep the previous
     * one, once their hooks ran. Also changes the remember token, which logs the other remembered browsers out:
     * `saveNewPassword()` keeps this one with `RememberedBrowser::keep()`.
     *
     * @param  array<string, mixed>  $attributes
     * @param  string  $reason  `change`, `reset`, or one of a plugin.
     * @param  array<int, Fortress>|null  $fortresses  Those `validateNewPassword()` gave, called before the
     *                                                 transaction; without them, the password is validated here.
     *
     * @throws ValidationException When `$fortresses` is not given and a rule of another fortress refuses the password.
     */
    protected function storePassword(Model&Authenticatable $user, string $password, array $attributes = [], string $reason = 'change', ?array $fortresses = null): void
    {
        $fortresses ??= $this->validateNewPassword($user, $password);

        $fromPlugins = [];

        foreach ($fortresses as $fortress) {
            $fromPlugins = [...$fromPlugins, ...$fortress->collectSavingPasswordAttributes($user, $password, $reason)];
        }

        // The password last: no column a plugin returns takes the place of the one the user chose.
        $user->forceFill([
            ...$fromPlugins,
            ...$attributes,
            UserAttributes::passwordColumn($user) => Hash::make($password),
        ]);

        $user->setRememberToken(Str::random(60));
        $user->save();
    }

    /**
     * The form checked the rules of the current fortress: those of the other fortresses of the user count too, as the
     * password is the same in every one, like a longer one an admin fortress asks for.
     *
     * @param  array<int, Fortress>  $fortresses  Those of the user, the current one first, as `fortressesOf()` gives
     *                                            them.
     *
     * @throws ValidationException When one of their rules refuses the password.
     */
    protected function validateForOtherFortresses(array $fortresses, string $password): void
    {
        $rules = [];

        foreach (array_slice($fortresses, 1) as $fortress) {
            $rules = [...$rules, ...$fortress->getNewPasswordRules()];
        }

        if ($rules !== []) {
            Validator::make(['password' => $password], ['password' => ['bail', ...$rules]])->validate();
        }
    }

    /**
     * The password is the same in every fortress of the user: their plugins take part too, like a history of
     * passwords kept by another one. `$current` comes first.
     *
     * @return array<int, Fortress>
     */
    protected function fortressesOf(Model&Authenticatable $user, Fortress $current): array
    {
        $others = array_filter(
            Guardian::getFortresses(),
            fn (Fortress $fortress): bool => $fortress !== $current && $fortress->hasUser($user),
        );

        return [$current, ...array_values($others)];
    }

    /**
     * Whoever knew the previous password: what the plugins revoke, like the other sessions. In `$fortress`, the current
     * one by default.
     */
    protected function revokeOtherAccess(Model&Authenticatable $user, ?Fortress $fortress = null): void
    {
        event(new RevokingAccess($fortress ?? Guardian::getCurrentOrDefaultFortress(), $user));
    }
}
