# Fortresses

A fortress is a set of authentication pages bound to a guard, with its routes and options. Register it in the `boot()` of a service provider: one registered once the application booted would have no routes, so it throws a `FortressRegistryConfigurationException`.

```php
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;

Guardian::registerFortress(Fortress::make()->basic());
```

## Presets

A preset turns on a set of features and gives the fortress an id (and `admin()` a path). It is a shortcut: the same can be done by hand, with `id()` and the method of each feature.

| Preset      | Id        | Default | Path     | Features                                                                       |
| ----------- | --------- | ------- | -------- | ------------------------------------------------------------------------------ |
| `basic()`   | `default` | yes     | `/`      | `login()`, `logout()`, `passwordReset()`, `passwordConfirmation()`             |
| `admin()`   | `admin`   | no      | `/admin` | Those of `basic()`                                                             |
| `product()` | `product` | no      | `/`      | Those of `basic()`, plus `registration()` and `emailVerification()` (required) |

- `basic()`, for an application where accounts are made by someone else: `/login`, `/logout`, `/forgot-password`, `/reset-password` and `/confirm-password`.
- `admin()`, for a back office next to another fortress: the pages of `basic()` under `/admin` (`/admin/login`...). Usually with a [guard](#id-default-and-guard) of its own and [`FortressUser`](#who-can-log-in) to keep the other users out.
- `product()`, for an application where anyone makes an account: `/register`, and `/email-verification/prompt` until the user verifies the e-mail (see [registration](login.md#registration) and [e-mail verification](login.md#e-mail-verification)).

Each preset takes another id, like `product('shop')`. One whose id isn't `default`, like `admin()`, `product()` or `basic('app')`, needs `default()` when it is the only fortress, or the main one (see [Id, default and guard](#id-default-and-guard)).

Change or turn off what a preset turned on with the method of the feature:

```php
Fortress::make()->product()->default()->emailVerification(isRequired: false);
Fortress::make()->basic()->passwordReset(forgotPasswordRouteAction: false, resetPasswordRouteAction: false);
```

Presets configure only Guardian: they add no middleware and no plugin (see [using a plugin](plugins.md#using-a-plugin)).

Each feature method, each preset and the other fluent methods (`guard()`, `path()`, `domain()`, `identifierType()`, `layout()`...) change only what they pass: an option left out, or `null`, keeps its current value. So the order doesn't matter: a preset after configuring keeps what was set, and a feature turned off before it stays off. `id()` and `path()` win over the preset, before or after it:

```php
Fortress::make()
    ->login(routeSlug: 'enter')
    ->product()                  // keeps /enter
    ->login(maxAttempts: 10);    // keeps /enter too
```

Presets can be combined, and the first one gives the id, unless one is passed: `admin()->product()` is the `admin` fortress under `/admin`, with registration.

Several fortresses can run side by side, each with its own `path()` or `domain()`:

```php
Guardian::registerFortress(Fortress::make()->basic());
Guardian::registerFortress(Fortress::make()->admin()->guard('admin'));
```

Fortresses on the same guard share the logged-in user: logged in to one, a user is logged in to the others. Give each its own `guard()` unless they let in the same users with the same [authentication steps](writing-plugins.md#logging-in). Guardian throws when fortresses share a guard but not their steps, as a second factor of one would be skipped by logging in to the other; who may enter each is up to [`FortressUser`](#who-can-log-in).

## Id, default and guard

Each fortress has an id, of up to 20 characters. The presets give one, or take another:

```php
Fortress::make()->basic('customers');
Fortress::make()->id('customers')->login()->logout();
```

- An id has only letters, digits, `-` and `_`, as it goes into route names and middleware parameters.
- The id `guard` is reserved: Guardian keeps what the fortresses of a guard share in the session under `guardian.guard.`, beside the `guardian.{id}.` of each fortress.
- A preset gives its id only while the fortress has none, and `id()`, like the id passed to a preset, replaces the one set before.
- A wrong id, a fortress without any and two fortresses with the same id throw (see [errors](lifecycle.md#errors)).

Exactly one fortress is the default, or booting throws a `FortressRegistryConfigurationException`. The route names of its pages start with `auth.` (`auth.login`, `auth.logout`...), while the others get `guardian.{id}.` in front (`guardian.admin.auth.login`). Without `default()`, the fortress whose id is `default` is the default one (`basic()`, but not `basic('customers')`), so a fortress of another preset or id needs `default()` when no other is, and `default(false)` turns it off. `default()` also takes a closure, given the fortress and read once the fortress is registered:

```php
Fortress::make()->product()->default();
Fortress::make()->product()->default(fn () => config('app.edition') === 'saas');
```

Outside the routes of a fortress, `Guardian::` calls go to the default one. To reach the others:

```php
Guardian::getFortress('admin');                        // a FortressRegistryConfigurationException for an id nobody registered
Guardian::getFortress();                               // the default
Guardian::getDefaultFortress();
Guardian::getCurrentOrDefaultFortress();               // the one of the request, or the default
Guardian::getCurrentFortress();                        // the one of the request, else the default (null without one)
Guardian::getFortresses();                             // every one, by id
Guardian::withCurrentFortress($fortress, fn () => ...); // runs the callback as that fortress's, then restores the one before
```

`setCurrentFortress($fortress)` sets the current one without restoring it, and `bootCurrentFortress()` dispatches [`ServingGuardian`](lifecycle.md) for it, once: the `SetUpFortress` middleware of the routes of a fortress calls both.

The methods configuring a fortress, which return it, aren't forwarded: `Guardian::layout('admin')` throws a `FacadeConfigurationException`, as the fortress serves the next requests too. Configure it where it is registered.

The guard is `web` unless you choose another one of `config/auth.php`, of up to 20 characters too (a longer name throws a `GuardConfigurationException`). Its user provider gives the model:

```php
Fortress::make()->admin()->guard('admin');
```

Users log in with their e-mail. To use another column, pick an `Identifier` (`Email`, `Username` or `LoginName`, of the `email`, `username` and `login` columns), or [one of a plugin](writing-plugins.md#identifiers), like a CPF, which also sets the validation and the field of the identifier on the pages, by its case or its value (`identifierType('username')`):

```php
use Datalogix\Guardian\Enums\Identifier;

Fortress::make()->product()->default()->identifierType(Identifier::Username);
```

The column must exist on the users table: Artisan checks it on boot.

Guardian keeps e-mails, usernames and logins in lower case, and looks them up that way: on PostgreSQL and SQLite, which compare with case, a user saved with `Ana@Example.com` by something else than Guardian can't log in or reset the password. Save them in lower case too, like with a mutator on the model, and lower those already there once:

```php
User::query()->update(['email' => DB::raw('lower(email)')]);
```

### Who can log in

To keep some users out of a fortress, like customers out of the admin one, implement `FortressUser` on the model. A user it refuses can't log in to it, with a password, a link or a plugin, nor register, and gets a 403 on its logged-in pages. It can still log out, and its login pages are open to it, to log in with another account:

```php
use Datalogix\Guardian\Contracts\FortressUser;
use Datalogix\Guardian\Fortress;

class User extends Authenticatable implements FortressUser
{
    public function canAccessFortress(Fortress $fortress): bool
    {
        return $fortress->getId() !== 'admin' || $this->is_admin;
    }
}
```

Logging in, it is told the error of a wrong password (`auth.failed`), and registering, that the account could not be created, unless the application's lang files have an `auth.cannot_access` line. Logging in, that line is shown only after the right password, so it tells that the password is right: define it only when that is acceptable, as for an account blocked by an administrator.

The logged-in user of a fortress, and whether one may access it:

```php
Guardian::user();
Guardian::auth();            // the guard
Guardian::isAuthenticated();
Guardian::canAccess($user);  // always true without FortressUser
Guardian::cannotAccess($user);
```

## Domains and paths

`path()` puts every route under a prefix, `domain()` on a host, and `domains()` on several. With several domains, each route name gets `{domain}.` in front of the feature name (`example.com.auth.login`, or `guardian.{id}.example.com.auth.login`):

```php
Fortress::make()->admin()->domain('admin.example.com');
Fortress::make()->basic()->domains(['example.com', 'example.org']);
```

`path(null)` and `domain(null)` keep the path and domains set before; `domains([])` removes the domains. Domains are kept in lower case, and `path()` without the slashes at its ends. When a fortress with `domain()` and one without share a path, a request to that domain reaches the first and other hosts the second, whatever order they were registered in.

Links are built on the domain of the request, or the first one of the fortress when the host isn't one of them. The links e-mailed by a fortress without `domain()` are built on `app.url` instead (see [links in e-mails](#links-in-e-mails)). A job queued during a request carries its fortress and domain, so the e-mails it sends link to the same host. `Guardian::getCurrentDomain($default)` gives that domain (the one of `setCurrentDomain()`, as for a queued job, else `$default` on the console and the host of the request otherwise).

After logging in, users go to the page they asked for, or to the home URL: by default the URL of the fortress, its path on the domain of the request when it is one of the fortress's, else on its first domain. Choose another one with a URL or a closure, given the fortress:

```php
->homeUrl('/dashboard')
->homeUrl(fn () => route('dashboard'))
```

Like the other options, `null` keeps the one set before; `withoutHomeUrl()` goes back to the path of the fortress.

### Links in e-mails

The links Guardian e-mails, to reset a password or to verify an e-mail, open the fortress that sent them when it has that page and lets the user in: its users are of the model of the user, and it doesn't keep them out.

Otherwise, like Laravel's own e-mail sent from elsewhere, or one sent from the fortress of the admins to a customer, they open the first fortress that has the page and lets the user in. When none does, they open the one that sent them if it has the page, or else the first that has it.

A fortress with `domain()` builds them on its domain, like its other links. One without builds them on `app.url` (`APP_URL`), not on the host of the request: a request with a forged `Host` header, asking to reset the password of someone else, would otherwise e-mail them a valid token pointing to the host of the attacker. Their scheme, port and path are those of `app.url` too, and without `app.url` they are built on the host of the request.

Build them yourself with `Guardian::getResetPasswordUrl($token, $user)` and `Guardian::getVerifyEmailUrl($user)`, `null` without the page. A plugin, or the application, building a link of its own to e-mail uses `$fortress->signedRoute($name, $parameters, $expiration)`, the same way: `$name` is the name of a route of the fortress without its prefixes, as for `route()`.

The plain links of an e-mail, like the page to reset the password in a security alert, are built on the same root: `$feature->getEmailUrl($parameters)` for a page (`null` while it is off, like `getUrl()`), such as `$fortress->getForgotPasswordFeature()->getEmailUrl()`; `$fortress->emailRoute($name, $parameters)` for another route of the fortress; and `$fortress->getEmailUrl()` for the fortress itself, its login page or else its path (unlike `getUrl()`, whoever is logged in to the request isn't the reader of the e-mail). `getUrl()` and `route()` build them on the host of the request: in a queued job, which has no request, that is `app.url` too, but an e-mail sent during a request with a forged `Host` header would point to the host of the attacker.

## Configuration

Most options are set per fortress (`registration()`, `passwordReset()`...). `php artisan about` lists the fortresses, with their guard, front-end, domains and path, whether it is the default, their features and plugins; then whether the migrations are loaded, published instead (`guardian.migrations` set to `false`) or none of them in use, and whether `guardian:prune` is scheduled. The global options are in the config file:

```bash
php artisan vendor:publish --tag=guardian-config
```

| Key                    |                                                                                                                                                                                                                                                                                                                                                                        |
| ---------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `framework`            | The front-end of the fortresses that don't choose one: `livewire` (default) or `inertia` (`GUARDIAN_FRAMEWORK`)                                                                                                                                                                                                                                                        |
| `middleware`           | The middleware of every route, before the ones of `middleware()`                                                                                                                                                                                                                                                                                                       |
| `livewire.assets`      | The Vite entry points the plain Blade layouts load once built (`null` loads none)                                                                                                                                                                                                                                                                                      |
| `migrations`           | Whether the migrations of the plugins load (`GUARDIAN_MIGRATIONS`)                                                                                                                                                                                                                                                                                                     |
| `database_connection`  | The connection of the tables of the plugins, the default one when `null` (`GUARDIAN_DB_CONNECTION`)                                                                                                                                                                                                                                                                    |
| `tables.users`         | The users tables that get the columns of the plugins                                                                                                                                                                                                                                                                                                                   |
| `cache_store`          | What Guardian and its plugins check on every server: rate limits, login links and codes, two-factor codes (sent and already used), revoked sessions and the lock of the recovery codes. Shared by every server and atomic (redis, database, memcached...); `null` uses `cache.limiter` for the rate limits and the default store for the rest (`GUARDIAN_CACHE_STORE`) |
| `queues.codes.*`       | The queue of what expires within minutes, which the plugins send (`GUARDIAN_CODES_QUEUE_CONNECTION`, `GUARDIAN_CODES_QUEUE`)                                                                                                                                                                                                                                           |
| `queues.mail.*`        | The queue of the other e-mails and jobs of the plugins, like those telling of the security events and the data export of the privacy plugin (`GUARDIAN_MAIL_QUEUE_CONNECTION`, `GUARDIAN_MAIL_QUEUE`)                                                                                                                                                                  |
| `prune.schedule`       | Whether `guardian:prune` is scheduled (`GUARDIAN_PRUNE_SCHEDULE`)                                                                                                                                                                                                                                                                                                      |
| `forget_deleted_users` | Whether deleting a user deletes what the plugins keep about it ([Deleted users](users.md#deleted-users)) (`GUARDIAN_FORGET_DELETED_USERS`)                                                                                                                                                                                                                             |

`tables.users` is `null` by default, and `[]` is the same: the table of the model of each fortress using the plugin, or else `users`. Or give it a list of table names and model classes. Don't rename them after migrating: the rollback reads these names. The plugins that add columns to it name them in their own config.

### Translations

Guardian's texts are in English, and it ships a Brazilian Portuguese translation (`pt_BR`), used when the locale of the application is `pt_BR`. The English texts are the translation keys. Publish them to `lang/vendor/guardian`, then change a text or add a language (`lang/vendor/guardian/{locale}.json`) there:

```bash
php artisan vendor:publish --tag=guardian-lang
```

The published files win over those Guardian and every plugin ship, and the `lang/{locale}.json` of the application wins over all of them.

### Publishing

Livewire views, those in use (built with tallkit when it is installed, in plain Blade otherwise), of Guardian and of every plugin:

```bash
php artisan vendor:publish --tag=guardian-views
```

Guardian has no migrations of its own: the plugins publish theirs under one tag (then set `guardian.migrations` to `false`):

```bash
php artisan vendor:publish --tag=guardian-migrations
```

Only the migrations of the plugins, and of their features, that your fortresses use run. `migrate:rollback`, `migrate:reset` and `migrate:status` find all of them, so one of a feature turned off since it ran is still rolled back. The columns they add to the users table carry a comment, so rolling back drops only those, never a column the table already had. SQLite and SQL Server keep no comments: there the columns stay after rolling back, rather than risk dropping one the table already had. The tables keep the user's key as a string, so integer, UUID and ULID keys all work.

## Commands

| Command            |                                                                                                                                                                                                                                                                                                                                                                                 |
| ------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `guardian:prune`   | Runs what the plugins prune, every day while one of them has something to prune ([Configuration](#configuration)): what their tables no longer need, like expired rows, or more, like the inactive accounts of the privacy plugin. It is scheduled `onOneServer()` and `withoutOverlapping()`, which need a cache store with atomic locks (`redis`, `database`, `memcached`...) |
| `guardian:install` | Registers a first fortress in a service provider of the application ([Quick start](installation.md#quick-start))                                                                                                                                                                                                                                                                |
| `guardian:logout`  | Logs users out everywhere ([Logging a user out everywhere](users.md#logging-a-user-out-everywhere))                                                                                                                                                                                                                                                                             |

`guardian:logout` finds the users with the model and identifier of the default fortress, or of `--fortress=` (an id nobody registered fails, listing the ids, and so does a fortress without a user model), those it keeps out included: a user blocked after being taken over is the one most to log out. `--id` finds them by key instead of by identifier (spaces around it are ignored). While it logs them out, that fortress is the current one (`Guardian::getCurrentFortress()`), for the listeners and plugins reading it. It logs them out of every fortress; a user whose logout fails, like on a plugin whose listener throws, is reported and the others are still logged out. Then it tells the warnings of every fortress of their model, those keeping them out included, and lists the users not found. A logout that failed or a user not found makes the command exit with a failure. The options:

| Command            | Options                                                                                                                                                                                        |
| ------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `guardian:install` | `--preset=` (`product` or `basic`), `--stack=` (`livewire`, `vue` or `react`)                                                                                                                  |
| `guardian:prune`   | `--days=name=N` (like `--days=account-events=30`), for what a plugin prunes, instead of its config; an unknown name, a name given twice or a value that isn't a whole number (0 or more) fails |
| `guardian:logout`  | `--fortress=`, `--id`                                                                                                                                                                          |

## In production

- **Trust your proxies.** Rate limits count per IP: behind a load balancer or Cloudflare, configure `trustProxies()` in `bootstrap/app.php`, or every visitor shares the same limit.
- **Set `APP_URL`.** A fortress without `domain()` builds the links of its e-mails, like the reset link, on `app.url` (see [links in e-mails](#links-in-e-mails)). Outside the local environment, `php artisan about` warns of a fortress that sends e-mails while `app.url` is unset or points to this machine (`localhost`, `127.0.0.1`). Its other links follow the host of the request: `trustHosts()` in `bootstrap/app.php` keeps them on yours.
- **Use a shared cache store** (redis, database...) for `guardian.cache_store`, so the rate limits hold across servers.
- **Morph map.** The tables of the plugins keep the morph alias of the user model (`Relation::morphMap()`), or its class name without one. Add an alias before renaming or moving a user model, so its rows follow it.
