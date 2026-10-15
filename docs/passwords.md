# Passwords

## Password reset

Every preset has it: users type their login at `/forgot-password` (`Guardian::forgotPasswordUrl()`), and the e-mail links to `/reset-password`. The answer is the same, and takes as long, whether the account exists or not. To tell users when there is no account, at the cost of revealing which ones exist:

```php
->passwordReset(revealsAccounts: true)
```

A user the fortress [keeps out](fortresses.md#who-can-sign-in) is answered like a login without an account. On `/reset-password`, unless accounts are revealed, an unknown login gets the same error as a wrong or expired link. Each page limits the attempts per IP on each login (`forgotPasswordMaxAttempts`, `resetPasswordMaxAttempts`) and, 10 times that, per IP whatever the login.

The e-mail links to the fortress that sent it, or, when it has no reset page (like Laravel's own e-mail sent from elsewhere), to a fortress that has one and lets the user in. Build the link yourself with `Guardian::getResetPasswordUrl($token, $user)`, `null` without the page.

It uses the default password broker of `config/auth.php`. Each fortress can use another one, for a guard with its own users:

```php
Fortress::make()->admin()->guard('admin')->passwordReset(passwordBroker: 'admins');
```

## Password confirmation

Every preset has it too: a page at `/confirm-password` (`Guardian::passwordConfirmationUrl()`) that asks for the password again before a sensitive action. The plugins that ask for it need it: a fortress without `passwordConfirmation()` that enables one of them throws a `PasswordConfirmationConfigurationException` on boot.

To ask for it on your own routes, use `Guardian::getPasswordConfirmationMiddleware()`. It returns `Datalogix\Guardian\Http\Middleware\RequirePassword:<fortress id>`, which sends users who haven't confirmed recently to the page of that fortress, or `null` without `passwordConfirmation()`:

```php
Route::middleware(['auth', Guardian::getPasswordConfirmationMiddleware()])->group(...);
Route::middleware(Guardian::getFortress('admin')->getPasswordConfirmationMiddleware())->group(...);
```

A confirmation lasts `auth.password_timeout` seconds (3 hours by default). Give a route its own, in seconds, after a comma:

```php
Route::middleware(Guardian::getPasswordConfirmationMiddleware().',300')->group(...);
```

It is kept per guard: confirming the password of the user of one fortress doesn't confirm it for another guard. Laravel's `password.confirm` middleware shares one confirmation between every guard of the session. To use it, or one of your own, anyway:

```php
->passwordConfirmation(middlewareName: 'password.confirm')
```

`getPasswordConfirmationMiddleware()` then returns that middleware with the route name of the page, which `password.confirm` takes.

To check it in your own code, or to mark it done after a check of your own:

```php
Guardian::passwordWasRecentlyConfirmed();    // within auth.password_timeout
Guardian::passwordWasRecentlyConfirmed(300); // within 5 minutes
Guardian::passwordConfirmedVia();            // 'password', the way of a plugin, or null
Guardian::markPasswordConfirmed();
```

## Password update

A page where signed-in users change their password, entering the current one:

```php
Fortress::make()->basic()->passwordUpdate();
```

It lives at `/account/password` (`Guardian::passwordUpdateUrl()`). It signs the other sessions out, records a [security event](users.md#security-events) and dispatches `PasswordChanged`. The [plugins](plugins.md#signing-in) may refuse the new password or add rules to it, like a policy for passwords.

Right after users confirm who they are another way than the password, given by a [plugin](plugins.md#signing-in), within 10 minutes and for one change, the current password isn't asked. That is how users who signed up another way, and never chose a password, choose one. A confirmation with the password still asks for it.
