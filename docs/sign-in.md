# Signing in

How accounts are made: sign-up and e-mail verification. Other ways of signing in come with [plugins](plugins.md).

## Failed attempts

Each IP address gets 5 attempts a minute on each login (`login(maxAttempts: 10)` to change it), and 10 times that whatever the login, so one password tried on many accounts is stopped too. Sign-up and the password reset pages have the same cap per IP, 10 times their own limit. To also stop an attack spread over many addresses, limit the failed attempts on each account within an hour:

```php
Fortress::make()->basic()->login(maxAttemptsPerAccount: 50);
```

Once reached, signing in to that account with its password pauses until the hour ends, and the `AccountEvent::LoginFailures` [security event](users.md#security-events) is recorded. Resetting or changing the password ends the pause. It is off by default: anyone who knows a login could pause it. Signing in with a link or a provider still works meanwhile. Like every limit of Guardian, reaching it dispatches Laravel's `Lockout` event.

## Sign-up

`product()` lets anyone make an account at `/sign-up` (`Guardian::signUpUrl()`), with a name, the login of the fortress, an e-mail when the login is another column, and a password. It allows 2 attempts a minute (`signUp(maxAttempts: 5)` to change it).

To ask users to accept your terms, give their URL: the page gets a checkbox linking to it, which must be ticked. When the users table has a `terms_accepted_at` column, it is filled with the time (no migration adds it):

```php
->signUp(termsUrl: '/terms')
->signUp(termsUrl: fn () => route('terms'))
```

## E-mail verification

`product()` also asks new users to verify their e-mail. Until they do, signing in and the routes of `authenticatedRoutes()` send them to `/email-verification/prompt` (`Guardian::emailVerificationPromptUrl()`), where they can get the e-mail again. The link in it opens `/email-verification/verify/{id}/{hash}`, signed, which works for `auth.verification.expire` minutes. Only user models that implement Laravel's `MustVerifyEmail` are asked.

The e-mail is sent on sign-up, by Laravel's `SendEmailVerificationNotification` listener when your application has it, or by Guardian otherwise, never both. The ways of signing in of some plugins verify the e-mail too.

To keep the pages without requiring a verified e-mail:

```php
->emailVerification(isRequired: false)
```

To require it on your own routes, add `Guardian::getEmailVerifiedMiddleware()`: Laravel's `verified` middleware, pointing to the prompt of the fortress (`null` with `isRequired: false`). Use another one with `middlewareName`:

```php
Route::middleware(['auth', Guardian::getEmailVerifiedMiddleware()])->group(...);

->emailVerification(middlewareName: 'verified.custom')
```

The limits of the two pages are `promptMaxAttempts` and `verifyMaxAttempts` (5 a minute each).

The e-mail links to the fortress that sent it, or, when it has no verification page (like Laravel's own e-mail sent from elsewhere), to a fortress that has one and lets the user in. Build the link yourself with `Guardian::getVerifyEmailUrl($user)`, `null` without the page.
