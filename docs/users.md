# Signed-in users

What Guardian does for the users once they are signed in: the pages listed for them, their sessions, what happens to their account (security events among it) and what happens to their data once deleted.

## Pages of a signed-in user

The pages of a signed-in user a fortress has, for a menu of your application (each with `page`, `label`, `url` and `danger`), while their feature is on:

```php
foreach (Guardian::getSignedInPages() as $link) { ... }
```

They are added with `signedInPage($page, $label, order: 100, danger: false)` (the core ones go by tens, from `update-password` at 10) and removed with `withoutSignedInPage($page)`. They use the [signed-in layout](fortresses.md#layouts).

## Sessions

Guardian's `AuthenticateSession` middleware signs a session out on its next request once the password changes elsewhere, or a [session fingerprint](plugins.md#signing-in) or a check of a plugin says so. The routes of the fortress have it: add it to your own authenticated routes. `getAuthenticateSessionMiddleware()` gives it with the fortress whose sessions to check (the default one without it):

```php
Route::middleware(['auth', Guardian::getAuthenticateSessionMiddleware()])->group(...);
Route::middleware(['auth:admin', Guardian::getFortress('admin')->getAuthenticateSessionMiddleware()])->group(...);
```

## Signing a user out everywhere

When an account is taken over, sign it out of every fortress: its "remember me" and what the plugins revoke on [`RevokingAccess`](plugins.md#data). Its open sessions end on their next request only with a plugin that checks them; without one they last until they expire:

```php
Guardian::signOutEverywhere($user);
```

```bash
php artisan guardian:sign-out jane@example.com
php artisan guardian:sign-out 42 --id --fortress=admin
```

The command warns when nothing signs the open sessions out, and tells what the plugins warn about. It returns how many sessions the plugins ended, and dispatches `SignedOutEverywhere` (with `fortress`, `user` and `sessions`). It is the `AccountEvent::SignedOutEverywhere` [security event](#security-events).

## Account events

Guardian tells what happens to the accounts, for the plugins and the application to keep it: sign-ins (how, with the details the plugins add), wrong passwords of accounts that exist, lockouts, sign-outs, the [security events](#security-events) and the events of the plugins. Each one dispatches `AccountEventRecorded` (with `fortress`, `user`, `event`, `details`, `ipAddress`, `userAgent`, `time` and `mailTo`). Guardian keeps and sends nothing itself:

```php
use Datalogix\Guardian\Events\AccountEventRecorded;

Event::listen(AccountEventRecorded::class, fn (AccountEventRecorded $event) => Log::info($event->event->describe($event->details)));
```

The events are `AccountEvent` cases, and those of the plugins (`Guardian::registerAccountEvents()`), each implementing `AccountEventType`: `describe($details)` tells what happened, like "Signed up" or the way of a plugin, `isFailure()` whether it went wrong and `isKeptByDefault()` whether it is worth keeping by default (all but sign-outs, `LoginFailures`, whose pause is already `LockedOut`, and those a plugin marks so).

`ipAddress` and `userAgent` are those of the request (`Datalogix\GuardianPluginKit\Support\DeviceName::fromUserAgent()` of the plugin kit names the device, like "Chrome on Windows"): those done from the terminal or a queued job have none.

### Security events

Some cases of `AccountEvent` change the security of an account, and are told to the user by a plugin that sends them, by e-mail or another way:

- its password is changed or reset (`PasswordChanged`, `PasswordReset`);
- signing in with the password is paused, after the failed attempts the fortress allows on an account (`LoginFailures`, `login(maxAttemptsPerAccount: 50)`);
- the application signs it out everywhere (`SignedOutEverywhere`).

They are recorded like any other, with `$fortress->recordAccountEvent($user, $event, $details, mailTo:)` (or `Guardian::recordAccountEvent()` for the current fortress), even when no plugin sends them. `mailTo` is another address than the user's, like the one an event must go to when the user no longer has it, and `tellUser: false` records one only to be kept: whoever tells the user skips it. `php artisan about` tells, for each fortress, whether a plugin tells the users (`tellsUsersWhen()`): without one, a changed password goes unnoticed. Some add details:

- `count`: the failed sign-ins (`LoginFailures`) or the sessions the plugins signed out (`SignedOutEverywhere`);
- `notes`: what a plugin did with signing out everywhere (`SignedOutEverywhere`).

`SignedOutEverywhere` leaves out `count` and `notes` when they are `0` or empty.

An enum with such cases implements `SecurityEventType`, which extends `AccountEventType`, like `AccountEvent`. Its methods but `isSecurityEvent()` only matter for the cases that are security events; the others answer neutrally (`label()` is `describe()`, no lines, off by default, no action):

| Method | |
| --- | --- |
| `isSecurityEvent()` | Whether the case changes the security of the account |
| `label()` | What happened, in a few words; `describe()` of a security event tells it too |
| `lines($details)` | What happened, told to the user, with the details joined by the `time`, `ip` and `device` |
| `isSentByDefault()` | Whether it is worth telling by default: all but those the application causes, like `SignedOutEverywhere` |
| `isCausedByTheApplication()` | Done to the user by the application, not something the user may not have done |
| `isUndoneByResettingThePassword()` | Whether resetting the password takes the account back, when the user did not do it |
| `action($details, $fortress)` | A button in place of resetting the password, like `['label' => ..., 'url' => ...]` |

## Deleted users

When a user model is deleted (force deleted, with soft deletes), what the plugins keep about it goes too, once the transaction commits. A soft deleted one may come back, so it keeps them, but loses at once the secrets the plugins keep: restored, it still signs in. Turn it off with `guardian.forget_deleted_users`, and call it yourself:

```php
Guardian::forgetUser($user);
```
