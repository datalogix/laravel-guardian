# Passwords

## Password reset

Every preset has it: users type their identifier at `/forgot-password` (`Guardian::getForgotPasswordUrl()`), and the e-mail links to `/reset-password`. The answer is the same, and takes as long, whether the account exists or not. To tell users when there is no account, at the cost of revealing which ones exist:

```php
->passwordReset(revealsAccounts: true)
```

A user the fortress [keeps out](fortresses.md#who-can-log-in) is answered like an identifier without an account. On `/reset-password`, unless accounts are revealed, an unknown identifier gets the same error as a wrong or expired link. Each page limits the attempts per IP on each identifier, 3 a minute on `/forgot-password` and 5 on `/reset-password` (`forgotPasswordMaxAttempts`, `resetPasswordMaxAttempts`), and, 10 times that, per IP whatever the identifier. `shouldRevealAccountsOnPasswordReset()` tells whether the fortress reveals accounts.

The e-mail links to the fortress that sent it when it has a reset page and lets the user in: one whose users are of the model of the user, and that doesn't keep them out. Otherwise, like Laravel's own e-mail sent from elsewhere or one sent from the fortress of the admins to a customer, it links to the first fortress that has the page and lets the user in; when none does, to the one that sent it if it has the page, or else to the first that has it. Once the password is reset, the user is sent to `Guardian::getLoginUrl()`. Build the link yourself with `Guardian::getResetPasswordUrl($token, $user)`, `null` without the page. A user without a value for the identifier of the fortress throws an `IdentifierValueMissingException`.

It uses the default password broker of `config/auth.php`. Each fortress can use another one, for a guard with its own users:

```php
Fortress::make()->admin()->guard('admin')->passwordReset(passwordBroker: 'admins');
```

`getPasswordBroker()` gives it, `null` for the default one, for a plugin sending its own links.

## Password confirmation

Every preset has it too: a page at `/confirm-password` (`Guardian::getConfirmPasswordUrl()`) that asks for the password again before a sensitive action. It allows 5 attempts a minute per user, from any IP address (`passwordConfirmation(maxAttempts: 10)` to change it). The plugins that ask for it need it: a fortress without `passwordConfirmation()` that enables one of them throws a `PasswordConfirmationConfigurationException` when the fortresses are validated.

To ask for it on your own routes, use `Guardian::getPasswordConfirmationMiddleware()`. It returns `Datalogix\Guardian\Http\Middleware\RequirePassword:<fortress id>`, which sends users who haven't confirmed recently to the page of that fortress (a JSON request gets a 423, as with Laravel's `password.confirm`), or `null` without `passwordConfirmation()`:

```php
Route::middleware(['auth', Guardian::getPasswordConfirmationMiddleware()])->group(...);
Route::middleware(Guardian::getFortress('admin')->getPasswordConfirmationMiddleware())->group(...);
```

`RequirePassword:{id}` given by hand to a fortress without `passwordConfirmation()` throws a `PasswordConfirmationConfigurationException` on the request.

A confirmation lasts `auth.password_timeout` seconds (3 hours by default). Give a route its own, in seconds, after a comma (the fortress must have `passwordConfirmation()`, or the middleware is only `,300`):

```php
Route::middleware(Guardian::getPasswordConfirmationMiddleware().',300')->group(...);
```

It is kept per guard and per user: confirming the password of the user of one fortress doesn't confirm it for another guard, nor for another user logging in to the same session. Laravel's `password.confirm` middleware shares one confirmation (`auth.password_confirmed_at`) between every guard of the session: Guardian writes it only for a fortress of the default guard, and forgets it when a user other than the one logged in to the fortress logs in, so they don't inherit it. To use it, or one of your own, anyway, on a fortress of the default guard:

```php
->passwordConfirmation(middlewareName: 'password.confirm')
```

`getPasswordConfirmationMiddleware()` then returns that middleware with the route name of the page, which `password.confirm` takes. A fortress of another guard can't: a confirmation made on the default guard would pass it, so it throws a `PasswordConfirmationConfigurationException` when the fortresses are validated. Keep Guardian's middleware there, which keeps the confirmation per guard.

To check it in your own code, or to mark it done after a check of your own:

```php
Guardian::passwordWasRecentlyConfirmed();    // within auth.password_timeout
Guardian::passwordWasRecentlyConfirmed(300); // within 5 minutes
Guardian::passwordConfirmationMethod();      // 'password', the way of a plugin, or null
Guardian::markPasswordConfirmed();
```

Without a logged-in user, `passwordWasRecentlyConfirmed()` is always `false`, even with a confirmation marked in the session.

An action that refuses with a `PasswordConfirmationException` because the password wasn't confirmed recently can send users to the page and back to where they were. Without `passwordConfirmation()` the exception is thrown again, so its message shows:

```php
use Datalogix\Guardian\Exceptions\PasswordConfirmationException;

try {
    app(DeleteAccount::class)($user); // an action of the privacy plugin
} catch (PasswordConfirmationException $exception) {
    return Guardian::redirectToPasswordConfirmation($exception, route('account'));
}
```

## Password update

The page where logged-in users change their password comes with the [account plugin](https://github.com/datalogix/laravel-guardian-account/blob/main/docs/account.md).

A plugin that changes the password itself validates it with `Support\Security\NewPasswordRules::forForm()` and saves it with `saveNewPassword($user, $password)` of `Actions\Concerns\SavesNewPassword`. Like a password reset, it logs the other sessions out, records a [security event](users.md#security-events) and dispatches `PasswordChanged`, but keeps this browser logged in. It refuses the current password with `PasswordChangeException::samePassword()`.

For a plugin doing the rest itself, the steps of `saveNewPassword()` are there one by one:

- `storePassword($user, $password, $attributes, $reason)` only saves it, with the hooks of the plugins and a new remember token, which ends the "remember me" of every browser, this one included (`Support\Session\RememberedBrowser::keep($user)` gives it back). Neither `$attributes` nor a hook replaces the password column. Call it inside `Guardian::wrapInDatabaseTransaction()`, as the plugins may refuse the password once its hooks ran.
- `validateNewPassword($user, $password, $fortress)` checks the rules of the user's other fortresses (the current fortress by default). Call it before the transaction, so no rule (like a lookup of leaked passwords) keeps one open, and pass the fortresses it returns as `storePassword(..., fortresses: $fortresses)`; without them, `storePassword()` checks the rules itself.
- Once it is saved, `completePasswordChange($user, $type, $fortress)` dispatches `RevokingAccess` and `PasswordChanged` and records the account event `$type`.

The [plugins](writing-plugins.md#logging-in) may refuse the new password or add rules to it, like a policy for passwords: `savingPassword()` gets `change`, or the `reason:` given to `saveNewPassword()`, like `expired`.

With `hashing.driver` set to `bcrypt`, `NewPasswordRules::forForm()` refuses a password longer than 72 bytes, as bcrypt ignores what follows.
