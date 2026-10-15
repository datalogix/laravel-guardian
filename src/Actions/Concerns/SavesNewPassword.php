<?php

namespace Datalogix\Guardian\Actions\Concerns;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\PasswordChanged;
use Datalogix\Guardian\Events\RevokingAccess;
use Datalogix\Guardian\Exceptions\PasswordChangeException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Middleware\AuthenticateSession;
use Datalogix\Guardian\Support\RememberedBrowser;
use Datalogix\Guardian\Support\UserAttributes;
use Illuminate\Auth\Events\OtherDeviceLogout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

trait SavesNewPassword
{
    protected function saveNewPassword(Model $user, string $password): void
    {
        if (Hash::check($password, $user->getAuthPassword())) {
            throw PasswordChangeException::samePassword();
        }

        Guardian::wrapInDatabaseTransaction(fn () => $this->storePassword($user, $password));

        // The new remember token signs the other browsers out: this one gets a cookie with it. Like Laravel's
        // logoutOtherDevices(), without hashing the password a second time.
        RememberedBrowser::keep($user);
        event(new OtherDeviceLogout(Guardian::getGuard(), $user));

        // This session keeps the new hash, so AuthenticateSession does not sign it out.
        AuthenticateSession::storePasswordHash($user);

        $fortress = $this->endOtherAccess($user);

        event(new PasswordChanged($fortress, $user));
        $fortress->recordAccountEvent($user, AccountEvent::PasswordChanged);
    }

    /**
     * Run in a transaction: the plugins may refuse the password, or keep the previous one, before it is saved.
     *
     * @param  array<string, mixed>  $attributes
     * @param  string  $reason  `change`, `reset`, or one of a plugin.
     */
    protected function storePassword(Model $user, string $password, array $attributes = [], string $reason = 'change'): void
    {
        $fromPlugins = Guardian::getCurrentOrDefaultFortress()->savingPasswordFor($user, $password, $reason);

        $user->forceFill([
            UserAttributes::passwordColumn($user) => Hash::make($password),
            ...$fromPlugins,
            ...$attributes,
        ]);

        $user->setRememberToken(Str::random(60));
        $user->save();
    }

    /**
     * Whoever knew the previous password: what the plugins revoke, like the other sessions.
     */
    protected function endOtherAccess(Model $user): Fortress
    {
        $fortress = Guardian::getCurrentOrDefaultFortress();

        event(new RevokingAccess($fortress, $user));

        return $fortress;
    }
}
