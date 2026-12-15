# Account activity

Account activity for Laravel Guardian: what happens to each account, kept and listed to its user.

## Installation

```bash
composer require datalogix/laravel-guardian-activity
php artisan migrate
```

```php
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\ActivityPlugin;

Guardian::registerFortress(Fortress::make()->product()->default()->plugin(ActivityPlugin::make()));
```

## What is kept

The plugin keeps the [account events](../users.md#account-events) of Guardian and of the other plugins. Users see theirs at `/account/activity`, newest first, 50 at a time, from every fortress that keeps them.

By default it keeps logins, wrong passwords, lockouts, security events and most events of the plugins. These are kept only when asked for: `logged_out`, `login_paused`, `logged_in_from_new_device` and those a plugin marks so.

```php
use Datalogix\Guardian\Enums\AccountEvent;

ActivityPlugin::make(only: [AccountEvent::LoggedIn, AccountEvent::LoginFailed])
ActivityPlugin::make(except: [AccountEvent::LoggedIn])
ActivityPlugin::make(accountEvents: false) // kept, without the page
```

With the [devices plugin](devices.md) on the fortress, a login tells when it came from a new device. Keeping `logged_in_from_new_device` without it throws when the fortresses are validated.

## Personal data

Each event keeps its time, IP address and browser, and its location once you set up [`IpLocation`](../writing-plugins.md#helpers):

- `ipAddress: 'masked'` keeps only the network (like `203.0.113.0`), and `ipAddress: false` keeps neither the address nor the location.
- `guardian:prune` deletes the events after 90 days.
- The data export of a user includes its activity (`activity`), and deleting the user deletes it. A soft deleted user keeps it.

## Reading it yourself

```php
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;

app(ActivityLog::class)->list($user);                    // the last 50
app(ActivityLog::class)->list($user, null);              // all of them
app(ActivityLog::class)->list($user, withDetails: true); // with the details of each event
app(ActivityLog::class)->page($user, before: $next);     // ['events' => [...], 'next' => ?int]
```

`ActivityPlugin::keepsFor($fortress, $event)` tells whether a fortress keeps an event.

## Options

| Option          | Default         | Description                                       |
| --------------- | --------------- | ------------------------------------------------- |
| `accountEvents` | `true`          | The page. `false` still keeps the activity        |
| `only`          | the recommended | The only events kept, by enum case or value       |
| `except`        | none            | Events not kept                                   |
| `ipAddress`     | `'full'`        | `'full'`, `'masked'` (`IpAddressMode`) or `false` |

The page also takes `accountEventsRouteSlug`, `accountEventsLayout`...: see [the options of a page](../plugins.md#the-options-of-a-page). It has no `Response` nor `MaxAttempts`.

| Config (`guardian-activity`) | Default                   | Description                                               |
| ---------------------------- | ------------------------- | --------------------------------------------------------- |
| `only`, `except`             | `null`, `[]`              | The same, for the fortresses that don't choose            |
| `prune.account_events_days`  | `90`                      | Days kept (`GUARDIAN_PRUNE_ACCOUNT_EVENTS_DAYS`)          |
| `tables.account_events`      | `guardian_account_events` | Change it only before migrating, as the rollback reads it |

## Pages

| Key              | Livewire component | Inertia page             |
| ---------------- | ------------------ | ------------------------ |
| `account-events` | `AccountEvents`    | `Guardian/AccountEvents` |

Its URL is `ActivityPlugin::get()->getAccountEventsUrl()`. It links to the password update page of the [account plugin](account.md), when the fortress has it.

## Documentation

- [Using a plugin](../plugins.md#using-a-plugin)
- [Publishing](../plugins.md#publishing): `guardian-activity-config` and `guardian-activity-lang`
