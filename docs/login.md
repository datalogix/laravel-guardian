# Logging in

The limits of logging in, and how accounts are made: registration and e-mail verification. Other ways of logging in come with [plugins](plugins.md).

## Failed attempts

Each IP address gets 5 attempts a minute on each identifier (`login(maxAttempts: 10)` to change it), and 10 times that whatever the identifier, so one password tried on many accounts is stopped too. A login with the right password, even one the fortress keeps out or that still waits on an authentication step, starts the count of its identifier over and gives its attempt back to the address (only that one: the others still count). Registration and the password reset pages have the same cap per IP, 10 times their own limit; registration also counts the e-mail asked apart from the identifier like an identifier, so one e-mail cannot be tried under identifier after identifier. To also stop an attack spread over many addresses, limit the failed attempts on each account within an hour (`accountDecaySeconds` changes it, at least 1 second, or a `LoginConfigurationException` is thrown):

```php
Fortress::make()->basic()->login(maxAttemptsPerAccount: 50, accountDecaySeconds: 1800);
```

The attempts count against the identifier typed and, when it finds an account, however it is spelled, against that account too. Once reached, logging in to that account with its password pauses until that time ends (fortresses of the same users and guard share it, so those with a login page must all pause accounts, with the same `maxAttemptsPerAccount` and `accountDecaySeconds`, or a `LoginConfigurationException` is thrown on booting), and the `AccountEvent::LoginPaused` [security event](users.md#security-events) is recorded. Resetting or changing the password ends the pause, and the message of the pause says so when the fortress has `passwordReset()`. It is off by default: anyone who knows an identifier could pause it. Logging in with a link or a provider still works meanwhile. Like every limit of Guardian but those of its route middleware, `Http\Middleware\ThrottleRequests` (the e-mail verification link, and `logout()` when limited), reaching it dispatches Laravel's `Lockout` event. Both count on `guardian.cache_store`. The count lives in `Support\Security\AccountLoginLimiter`, made through the container: bind another to count another way.

## Registration

`product()` lets anyone make an account at `/register` (`Guardian::getRegisterUrl()`), with a name, the identifier of the fortress, an e-mail when the identifier is another column, and a password. It allows 2 attempts a minute (`registration(maxAttempts: 5)` to change it).

Add fields of your own with `registrationField()`: its rules, as an array, a string like `'required|string'`, or a closure `fn (Fortress $fortress)` returning either, and, to save it other than as an attribute of the user, `save`, called once the user is created, in the same transaction. They are sent under `fields.{name}`, and their inputs go in the `register.fields` slot, after the password. A field name must not be empty or have `.` or `*` (a `RegistrationConfigurationException`). The identifier, the e-mail, the password and the fields without `save` are saved whatever the `$fillable` of the model; the other attributes, like the name, follow it:

```php
->registrationField('phone', ['nullable', 'string', 'max:20'])
->registrationField('newsletter', ['boolean'], save: fn (Model $user, mixed $value, Fortress $fortress) => $value && Newsletter::subscribe($user))
->slot('register.fields', 'phone', livewire: 'register.phone', inertia: 'RegisterPhone')
```

With Livewire, the view binds `fields.phone`: `<tk:input wire:model="fields.phone" name="fields.phone" label="Phone" />` with tallkit, or `<x-guardian::field label="Phone" name="fields.phone" :required="false" />` without it (its fields are required unless told otherwise). With Inertia, a component of the [`slots` folder](writing-plugins.md#features-and-pages) uses the form of the page: `useRegisterForm()` (from `../components/registerForm`), which throws outside the slot. `withoutRegistrationField('phone')` removes one. The [privacy plugin](https://github.com/datalogix/laravel-guardian-privacy/blob/main/docs/privacy.md) adds the acceptance of your terms this way.

## E-mail verification

`product()` also asks new users to verify their e-mail. Until they do, logging in and the routes of `authenticatedRoutes()` send them to `/email-verification/prompt` (`Guardian::getEmailVerificationPromptUrl()`), where they can get the e-mail again. The link in it opens `/email-verification/verify/{id}/{hash}`, signed, which works for `auth.verification.expire` minutes. Only user models that implement Laravel's `MustVerifyEmail` are asked: `php artisan about` warns when a fortress requires it for a model that doesn't.

The e-mail is sent on registration, by Laravel's `SendEmailVerificationNotification` listener when your application has it, or by Guardian otherwise, never both. The ways of logging in of some plugins verify the e-mail too. A user model without the `Notifiable` trait throws an `EmailVerificationConfigurationException` when the verification e-mail would be sent, checked on registration before the user is created.

To keep the pages without requiring a verified e-mail:

```php
->emailVerification(isRequired: false)
```

`isEmailVerificationRequired()` tells whether the fortress requires it.

It is a [logged-in requirement](writing-plugins.md#logging-in), checked on every logged-in page of the fortress, not only after logging in: an unverified user goes to the prompt. Your own routes check them with the rest of the middleware of the logged-in pages, `Guardian::getAuthenticatedMiddleware()` (see [routes of the application](users.md#routes-of-the-application)), or alone with `Guardian::getAuthenticatedRequirementsMiddleware()` after `auth` (`allowing: ['email-verification']` to either, for a route an unverified user may still reach):

```php
Route::middleware(['auth', Guardian::getAuthenticatedRequirementsMiddleware()])->group(...);
```

The limits of the two pages are `promptMaxAttempts`, per user, and `verifyMaxAttempts` (5 a minute each).

The e-mail links to the fortress that sent it when it has a verification page and lets the user in: one whose users are of the model of the user, and that doesn't keep them out. Otherwise, like Laravel's own e-mail sent from elsewhere or one sent from the fortress of the admins to a customer, it links to the first fortress that has the page and lets the user in; when none does, to the one that sent it if it has the page, or else to the first that has it. Build the link yourself with `Guardian::getVerifyEmailUrl($user)`, `null` without the page.
