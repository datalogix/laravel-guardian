# Logged-in users

What Guardian does for the users once they are logged in: the pages listed for them, their sessions, what happens to their account (security events among it) and what happens to their data once deleted.

## Pages of a logged-in user

The pages of a logged-in user a fortress has, for a menu of your application (each with `page`, `label`, `url` and `isDangerous`), while their feature is on:

```php
foreach (Guardian::getAuthenticatedPages() as $link) { ... }
```

They are added with `authenticatedPage($page, $label, order: 100, isDangerous: false)` and removed with `withoutAuthenticatedPage($page)`. Guardian lists none itself: the plugins and the application add them, those of the plugins mostly by tens, like `update-password` of the account plugin at 10, after its profile at 5, and `delete-account` of the privacy plugin last, at 80. The label is translated when shown. Their pages use the [logged-in layout](fortresses.md#layouts) when their feature says so (`usesAuthenticatedLayout()`), like those of the plugins.

## Routes of the application

Give your own logged-in routes the middleware of the logged-in pages of the fortress, `getAuthenticatedMiddleware()`: in their order, `Authenticate` (logged in to the guard of the fortress, else sent to its login page), `AuthenticateSession` (its [sessions](#sessions) checked), the [logged-in requirements](writing-plugins.md#logging-in) (like the e-mail verification, or the terms of the privacy plugin) and what the application and the plugins add with [`authenticatedMiddleware()`](fortresses.md#middleware), like the setup required by the two-factor plugin. They name the fortress (`Authenticate:{id}`, `AuthenticateSession:{id}`...), which is the current one for the rest of the request, so those of a fortress other than the default one work alone too:

```php
Route::middleware(['web', ...Guardian::getAuthenticatedMiddleware()])->group(...);
Route::middleware(['web', ...Guardian::getAuthenticatedMiddleware(allowing: ['email-verification'])])->group(...);
Route::middleware(['web', ...Guardian::getFortress('admin')->getAuthenticatedMiddleware()])->group(...);
```

`allowing` lets a user reach the route with those requirements unmet. To pick only some of them, next to an `auth` middleware of the guard of the fortress, use the middleware one by one: `getAuthenticateSessionMiddleware()` (below), `getAuthenticatedRequirementsMiddleware()` ([e-mail verification](login.md#e-mail-verification)) and those of the plugins, like `getTwoFactorSetupMiddleware()` of the two-factor plugin.

## Sessions

Guardian's `AuthenticateSession` middleware logs a session out on its next request once the password changes elsewhere, or a [session check](writing-plugins.md#logging-in) of a plugin says so. The routes of the fortress have it, and so do yours with [`getAuthenticatedMiddleware()`](#routes-of-the-application). `getAuthenticateSessionMiddleware()` gives it with the fortress whose sessions to check (`AuthenticateSession` without a fortress id checks the default one), which is the current one for the rest of the request. The route must use the guard of that fortress: `AuthenticateSession:{id}` on a route of another guard throws a `GuardConfigurationException`, guests included, so the mistake shows while the route is written. On the routes of the fortress itself it uses the guard of the fortress, even with `Authenticate` removed:

```php
Route::middleware(['auth', Guardian::getAuthenticateSessionMiddleware()])->group(...);
Route::middleware(['auth:admin', Guardian::getFortress('admin')->getAuthenticateSessionMiddleware()])->group(...);
```

## Logging a user out everywhere

When an account is taken over, log it out of every fortress: its "remember me" and what the plugins revoke on [`RevokingAccess`](writing-plugins.md#data). Its open sessions end on their next request only with a plugin that checks them; without one they last until they expire:

```php
Guardian::logoutEverywhere($user);
Guardian::logoutEverywhere($user, notes: ['The recovery codes were renewed.']);
```

```bash
php artisan guardian:logout jane@example.com
php artisan guardian:logout 42 --id --fortress=admin
```

The command warns when nothing logs the open sessions out, and tells what the plugins warn about, for every fortress of their model (`[admin] ...`), those keeping them out included, as they are logged out of all of them. `logoutEverywhere()` first changes the remember token, so "remember me" ends even when a plugin's listener fails, then returns how many sessions the plugins ended (dispatching [`RevokingAccess`](writing-plugins.md#data) with `everywhere`), and records the `AccountEvent::LoggedOutEverywhere` [security event](#security-events), with `count` and `notes`.

### Revoking the access of the other browsers

After something that keeps others out changes, like the two-factor secret, revoke the access of every other browser of the user, keeping the one that changed it logged in:

```php
Guardian::revokeOtherAccess($user);
Guardian::getFortress('admin')->revokeOtherAccess($user);
```

Like `logoutEverywhere()`, it first changes the remember token, so the "remember me" of the other browsers ends, but queues this browser's cookie again with the new token, then dispatches [`RevokingAccess`](writing-plugins.md#data) without `everywhere` (only for a user that is a model), so the plugins end the rest, like the other sessions. It records no account event: what changed records its own.

## Account events

Guardian tells what happens to the accounts, for the plugins and the application to keep it: logins (how, with the details the plugins add), wrong passwords of accounts that exist, lockouts, logouts, the [security events](#security-events) and the events of the plugins. Each one dispatches `AccountEventRecorded` (with `fortress`, `user`, `type`, `details`, `ipAddress`, `userAgent`, `occurredAt`, `mailTo` and `notifyUser`; `occurredAt` is a `CarbonImmutable` in the time zone of the application, and the IP address and user agent are `null` on the console). Guardian keeps and sends nothing itself:

```php
use Datalogix\Guardian\Events\AccountEventRecorded;

Event::listen(AccountEventRecorded::class, fn (AccountEventRecorded $event) => Log::info($event->type->describe($event->details)));
```

The event is dispatched synchronously and can't be queued, as it carries the fortress: for work in a queue, the listener dispatches a job with the ids it needs.

The events are `AccountEvent` cases, and those of the plugins (`Guardian::registerAccountEvents()`), each implementing `AccountEventType`: `describe($details)` tells what happened, like "Registered" or the way of a plugin, `isFailure()` whether it went wrong and `isKeptByDefault()` whether it is worth keeping by default (all but `LoggedOut`, `LoginPaused`, whose pause is already `LockedOut`, and those a plugin marks so).

`ipAddress` and `userAgent` are those of the request (`Datalogix\Guardian\Support\Requests\DeviceName::fromUserAgent()` names the device, like "Chrome on Windows", and `Datalogix\Guardian\Support\Requests\IpLocation::current()` tells where the request came from, once the application says how; see the [helpers](writing-plugins.md#helpers)): those done from the terminal or a queued job have none.

### Security events

Some account events change the security of an account, and are told to the user by a plugin that sends them, by e-mail or another way:

- its password is changed or reset (`PasswordChanged`, `PasswordReset`);
- logging in with the password is paused, after the failed attempts the fortress allows on an account (`LoginPaused`, `login(maxAttemptsPerAccount: 50)`);
- the application logs it out everywhere (`LoggedOutEverywhere`);
- it is logged in from a device it never was, with the [devices plugin](https://github.com/datalogix/laravel-guardian-devices/blob/main/docs/devices.md) (`DeviceAccountEvent::LoggedInFromNewDevice`, recorded right after `LoggedIn`; neither kept nor told by default).

They are recorded like any other, with `$fortress->recordAccountEvent($user, $type, $details, mailTo: null, notifyUser: true)` (or `Guardian::recordAccountEvent()` for the current fortress), even when no plugin sends them. `mailTo` is another address than the user's, like the one an event must go to when the user no longer has it, and `notifyUser: false` records one only to be kept: whoever notifies the user skips it. Without a plugin notifying the users, like the [notifications plugin](https://github.com/datalogix/laravel-guardian-notifications/blob/main/docs/notifications.md), whose fortresses `php artisan about` lists, a changed password goes unnoticed. Some add details:

- `count`: the failed logins (`LoginPaused`) or the sessions the plugins logged out (`LoggedOutEverywhere`);
- `decay_seconds`: the seconds the failed logins were counted within, told in the language of the reader, like "1 hour" (`LoginPaused`; without it or `count`, or when either isn't a whole number or `decay_seconds` isn't above 0, the lines tell no numbers);
- `notes`: the lines given to `logoutEverywhere($user, notes: [...])`, like what a plugin did with it (`LoggedOutEverywhere`);
- `per_account`: `true` when the failed logins of the account, not those of the address, reached the limit (`LockedOut`).

`LoggedOutEverywhere` leaves out `count` and `notes` when they are `0` or empty.

An enum with such cases implements `SecurityEventType`, which extends `AccountEventType`, like `AccountEvent`. All its methods other than `isSecurityEvent()` only matter for the cases that are security events; the others answer neutrally (a short `label()`, no lines, off by default, no action). `label()` must not fall back on `describe()`, whose default is the label, or a case left out of both recurses forever:

| Method                           |                                                                                                                                                                                                        |
| -------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `isSecurityEvent()`              | Whether the case changes the security of the account                                                                                                                                                   |
| `label()`                        | What happened, in a few words, told to the user (the subject of the e-mail); `describe()` tells it for the history, and falls back on it by default                                                    |
| `lines($details)`                | What happened, told to the user, with the details joined by the `time`, `ip` and `device`; it may run in a queued notification, where there is no fortress                                             |
| `isNotifiedByDefault()`          | Whether it is worth telling by default: usually all but those the application causes, like `LoggedOutEverywhere`, unless the user must know, like an account deleted for being inactive                |
| `isCausedByApplication()`        | Done to the user by the application, not something the user may not have done                                                                                                                          |
| `isRecoverableByPasswordReset()` | Whether resetting the password takes the account back, when the user did not do it                                                                                                                     |
| `action($details, $fortress)`    | A button of its own, like `['label' => ..., 'url' => ...]`: in place of resetting the password, or, when resetting would not help, next to asking to contact you, like a link undoing an e-mail change |

## Deleted users

When a user model is deleted (force deleted, with soft deletes), what the plugins keep about it goes too, once the transaction commits. A soft deleted one may come back, so it keeps them, but loses at once the secrets the plugins keep: restored, it still logs in. Turn it off with `guardian.forget_deleted_users`, and call it yourself (in a transaction, it waits for the commit), with `secretsOnly` for a soft deleted user:

```php
Guardian::forgetUser($user);
Guardian::forgetUser($user, secretsOnly: true);
```

A user that was never saved (no key) throws an `UnsavedUserException`.
