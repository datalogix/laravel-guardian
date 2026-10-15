# Fortresses

A fortress is an authentication flow bound to a guard: its pages, routes and options. Register it in a service provider:

```php
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;

Guardian::registerFortress(Fortress::make()->basic());
```

## Presets

| Preset      | Id        | Includes                                       |
| ----------- | --------- | ---------------------------------------------- |
| `basic()`   | `default` | Login, logout, password reset and confirmation |
| `admin()`   | `admin`   | `basic()` under `/admin`                       |
| `product()` | `product` | `basic()` with sign-up and e-mail verification |

Enable more on top of a preset:

```php
Fortress::make()->product()->default()->passwordUpdate();
```

Presets configure only Guardian: [plugins](plugins.md) are added with `plugin()`, with their own options:

```php
Fortress::make()->product()->default()->plugin(PlansPlugin::make(trial: true));
```

Each feature method, and each preset, changes only what it passes: an option left out, or `null`, keeps its current value. Calling one again, or a preset after configuring, keeps the rest. `default()`, and the `path()` of `admin()`, win whether they come before or after the preset:

```php
Fortress::make()
    ->login(routeSlug: 'sign-in')
    ->product()                  // keeps /sign-in
    ->login(maxAttempts: 10);    // keeps /sign-in too
```

Several fortresses can run side by side, each with its own `path()` or `domain()`:

```php
Guardian::registerFortress(Fortress::make()->basic());
Guardian::registerFortress(Fortress::make()->admin());
```

## Id, default and guard

Each fortress has an id, of up to 20 characters. The presets give one, or take another:

```php
Fortress::make()->basic('customers');
Fortress::make()->id('customers')->login()->logout();
```

Registering two fortresses with the same id throws a `FortressIdException`.

Exactly one fortress is the default, or booting throws a `NoDefaultFortressSetException` or a `MultipleDefaultFortressesException`. The route names of its pages start with `auth.` (`auth.login`, `auth.logout`...), while the others get `guardian.{id}.` in front (`guardian.admin.auth.login`). `basic()` is the default only while its id is `default`, so a fortress made with `admin()`, `product()` or another id needs `default()` when no other is (before or after the preset). `default()` also takes a closure, read when it is needed:

```php
Fortress::make()->product()->default();
Fortress::make()->product()->default(fn () => config('app.edition') === 'saas');
```

Outside the routes of a fortress, `Guardian::` calls go to the default one. To reach the others:

```php
Guardian::getFortress('admin');                        // a FortressIdException for an id nobody registered
Guardian::getFortress('Admin_Panel', isStrict: false); // ignoring case, - and _
Guardian::getFortress();                               // the default
Guardian::getDefaultFortress();
Guardian::getCurrentFortress();                        // the one of the request, or the default
Guardian::getFortresses();                             // every one, by id
```

The guard is `web` unless you choose another one of `config/auth.php`, of up to 20 characters too (a longer name throws an `UnsupportedAuthGuardException`). Its user provider gives the model:

```php
Fortress::make()->admin()->guard('admin');
```

Users sign in with their e-mail. To use another column, pick an `IdentifierKey` (`email`, `username` or `login`), or [one of a plugin](plugins.md#identifiers), like a CPF, which also sets the validation and the field of the login, by its case or its value (`identifierKey('username')`):

```php
use Datalogix\Guardian\Enums\IdentifierKey;

Fortress::make()->product()->default()->identifierKey(IdentifierKey::Username);
```

The column must exist on the users table: Artisan checks it on boot.

### Who can sign in

To keep some users out of a fortress, like customers out of the admin one, implement `FortressUser` on the model. A user it refuses can't sign in to it, with a password, a link or a plugin, nor sign up, and gets a 403 on its signed-in pages. It can still sign out, and its sign-in pages are open to it, to sign in with another account:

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

The signed-in user of a fortress, and whether one may access it:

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

After signing in, users go to the page they asked for, or to the home URL: by default the path of the fortress. Choose another one with a URL or a closure:

```php
->homeUrl('/dashboard')
->homeUrl(fn () => route('dashboard'))
```

## Pages and routes

Most features take the same options to change their page:

- `routeAction`: the controller or Livewire component of the page, or `false` to turn the page off;
- `routeSlug`: its path (`login`, `account/password`...);
- `routeName`: its route name;
- `response`: the `Responsable` class used after the form succeeds, like `LoginResponse`;
- `maxAttempts`: how many attempts each minute, or `false` for no limit;
- `layout`: the layout of the page (Livewire only, see [Layouts](#layouts)).

`logout()` has no `layout`, as it shows no page.

Features with two pages prefix them, like `passwordReset(forgotPasswordRouteSlug: ..., resetPasswordRouteSlug: ...)` or `emailVerification(promptRouteSlug: ..., verifyRouteSlug: ...)`:

```php
->login(routeSlug: 'sign-in', maxAttempts: 10)
->signUp(routeAction: false)
```

A `response` of your own can flash a message with `Datalogix\Guardian\Response\Notifier::notify('Your password has been changed.', 'success')`. The message is a translation key, translated by Notifier itself: don't pass it through `__()`, and give its placeholders as the third argument.

Each page has a URL helper, `null` when the page is off: `Guardian::loginUrl()`, `Guardian::logoutUrl()`, and the ones the other pages name, like `Guardian::signUpUrl()`.

The logout route accepts any method, GET included, so a plain link signs out. Only a POST, like a form with `@csrf`, is checked against CSRF: a GET from another site can sign users out. To accept POST only, give `logout()` a controller that refuses the others:

```php
use Datalogix\Guardian\Http\Controllers\LogoutController;

class PostLogoutController extends LogoutController
{
    public function __invoke()
    {
        abort_unless(request()->isMethod('post'), 405);

        return parent::__invoke();
    }
}

->logout(routeAction: PostLogoutController::class)
```

To add routes of your own to the fortress, under its path, middleware and route name prefix, use `routes()`. `authenticatedRoutes()` adds the middleware of the signed-in pages too: sign-in, e-mail verification when required, and those of the [plugins](plugins.md#signing-in). Link to them with `$fortress->route()`:

```php
->authenticatedRoutes(fn () => Route::get('dashboard', Dashboard::class)->name('dashboard'))

Guardian::getFortress('admin')->route('dashboard');
```

## Middleware

Every route of a fortress gets the `guardian.middleware` config (`['web']`), then the ones of `middleware()`. The signed-in pages also get Guardian's `Authenticate` and `AuthenticateSession`; `authMiddleware()` adds to them. `withoutMiddleware()` removes any of them, from both:

```php
->middleware([HandleInertiaRequests::class])
->authMiddleware([EnsureSubscribed::class])
->withoutMiddleware([AuthenticateSession::class])
```

Without `web` the pages lose their session and CSRF protection, and without `Authenticate` the signed-in pages are open to guests.

Livewire runs the middleware of a page again on each of its requests only when it is persistent. Pass `isPersistent: true`, or use `persistentMiddleware()` for one already there:

```php
->middleware([EnsureTenant::class], isPersistent: true)
->persistentMiddleware([EnsureTenant::class])
```

## Front-ends

**Livewire** is the default (`guardian.framework`, or `GUARDIAN_FRAMEWORK=inertia`). To change the pages of a fortress, point it to a folder of views; pages missing from it keep the bundled ones:

```php
Fortress::make()->livewire(views: 'admin.auth')->admin();
```

**Inertia** ships default pages for Vue and React. Add your `HandleInertiaRequests` middleware and publish the pages:

```php
Fortress::make()->inertia()->product()->default()->middleware([HandleInertiaRequests::class]);
```

```bash
php artisan vendor:publish --tag=guardian-inertia-vue    # or guardian-inertia-react
```

They are published to `resources/js/pages/Guardian`, and need `@inertiajs/vue3` or `@inertiajs/react` 3.8 or later, with Vue 3.5 or React 19.

The components are `Guardian/Login`, `Guardian/ChangePassword`... Change the folder with `prefix`, or name the component of some pages with `pages`, by their [keys](#page-keys):

```php
->inertia(prefix: 'Admin/Auth', pages: ['login' => 'Admin/SignIn'])
```

Each page gets the URLs it posts to under `endpoints`, like `endpoints.submit`.

## Layouts

The Livewire pages use the `simple` layout, or `split`. Change it for every page, for one, or only for the pages of a signed-in user's account, to put them in the layout of your application, with its menu:

```php
use Datalogix\Guardian\Framework\Livewire\Layout;

Fortress::make()->product()
    ->layout(Layout::Split)
    ->layoutForPage('login', Layout::Simple)
    ->signedInLayout('layouts.app');
```

`layoutForPage($page, null)` drops the layout given to a page. `signedInLayout()` is for the pages of a signed-in user, those whose feature says so (`usesSignedInLayout()`): the password update one, and those of the plugins. Such a page shown during sign-in keeps the sign-in layout.

Layouts, and the `layout` options of each feature, only apply to the Livewire pages. An Inertia fortress that sets one fails on boot: its pages choose their own. The pages of a signed-in user use the `SignedInLayout` component, which wraps the sign-in `AuthLayout`: after publishing the pages, replace it with the layout of your application.

### Page keys

`layoutForPage()` and `inertia(pages: [...])` take the key of a page:

| Feature | Keys |
| --- | --- |
| `login()`, `signUp()` | `login`, `sign-up` |
| `passwordReset()` | `forgot-password`, `reset-password` |
| `passwordConfirmation()`, `passwordUpdate()` | `confirm-password`, `update-password` |
| `emailVerification()` | `email-verification-prompt` |

## Lifecycle

A fortress boots on the first request to one of its routes. Run code then with `bootUsing()`:

```php
->bootUsing(fn (Fortress $fortress) => View::share('brand', 'Admin'))
```

Booting dispatches `FortressBootStarting`, then `FortressBootCompleted`, or `FortressBootFailed` with the `exception`. The routes of the presets also dispatch `ServingGuardian`, which `Guardian::serving()` listens to:

```php
Guardian::serving(fn () => Vite::useBuildDirectory('auth'));
```

When the application boots, before any fortress does, Guardian checks them all and throws on a configuration that can't work:

- `NoFortressRegisteredException`: no fortress was registered (not in the terminal, so Artisan still runs right after installing);
- `NoDefaultFortressSetException`, `MultipleDefaultFortressesException`: no default fortress, or several;
- `FortressRouteCollisionException`: two fortresses register the same route (method, domain and path): give one its own `path()` or `domain()`;
- `FrameworkConfigurationException`: the package of the front-end isn't installed, the bundled Livewire views are used without `datalogix/tallkit`, or an Inertia fortress sets a layout;
- `EmailVerificationConfigurationException`: e-mail verification is required while its prompt or verify page is off, or a fortress that creates users (sign-up, or a plugin with `createsUsersWhen()`) of a `MustVerifyEmail` model has no `emailVerification()`, while Laravel's `SendEmailVerificationNotification` listener would e-mail them a link to it;
- `IdentifierColumnConfigurationException`, only in the terminal: the users table has no column for the login of the fortress, or, when the login isn't the e-mail, no `email` column while a feature sends e-mails (sign-up, password reset, required e-mail verification, or a plugin with `sendsEmailsWhen()`).

Creating an account (sign-up) and saving a new password run in a database transaction, on the connection of the user model. When `guardian.database_connection` is another connection, both get a transaction and a failure rolls both back, but they commit one after the other, not atomically. Turn it off with `databaseTransactions(false)`, or a closure read each time.

## Configuration

Most options are set per fortress (`signUp()`, `passwordUpdate()`...). `php artisan about` lists the fortresses, with their guard, front-end, path, features and plugins, and whether `guardian:prune` is scheduled. The global options are in the config file:

```bash
php artisan vendor:publish --tag=guardian-config
```

| Key | |
| --- | --- |
| `framework` | The front-end of the fortresses that don't choose one (`GUARDIAN_FRAMEWORK`) |
| `middleware` | The middleware of every route, before the ones of `middleware()` |
| `livewire.cache_path` | Where `guardian:cache-components` writes the components (`GUARDIAN_LIVEWIRE_CACHE_PATH`) |
| `migrations` | Whether Guardian's migrations run (`GUARDIAN_MIGRATIONS`) |
| `database_connection` | The connection of the tables of the plugins (`GUARDIAN_DB_CONNECTION`) |
| `tables.users` | The users tables that get the columns of the plugins |
| `columns.*` | The names of the user columns |
| `cache_store` | Where the rate limits, and what the plugins count, are kept (`GUARDIAN_CACHE_STORE`) |
| `queues.codes.*` | The queue of what expires within minutes, which the plugins send (`GUARDIAN_CODES_QUEUE_CONNECTION`, `GUARDIAN_CODES_QUEUE`) |
| `queues.mail.*` | The queue of the other e-mails the plugins send, like those telling of the security events (`GUARDIAN_MAIL_QUEUE_CONNECTION`, `GUARDIAN_MAIL_QUEUE`) |
| `prune.schedule` | Whether `guardian:prune` is scheduled (`GUARDIAN_PRUNE`) |
| `forget_deleted_users` | Whether deleting a user deletes what Guardian keeps about it (`GUARDIAN_FORGET_DELETED_USERS`) |

`tables.users` is `null` by default: the table of the model of each fortress. Or give it a list of table names and model classes. Don't rename the tables or columns after migrating: the rollback reads these names.

### Translations

Guardian's texts are in English, and it ships a Brazilian Portuguese translation (`pt_BR`), used when the locale of the application is `pt_BR`. The English texts are the translation keys. Publish them to `lang/vendor/guardian`, then change a text or add a language (`lang/vendor/guardian/{locale}.json`) there:

```bash
php artisan vendor:publish --tag=guardian-lang
```

The published files win over Guardian's, and the `lang/{locale}.json` of the application wins over both.

### Publishing

Livewire views:

```bash
php artisan vendor:publish --tag=guardian-views
```

Migrations (then set `guardian.migrations` to `false`):

```bash
php artisan vendor:publish --tag=guardian-migrations
```

Only the migrations of the features your fortresses use run. `migrate:rollback`, `migrate:reset` and `migrate:status` find all of them, so one of a feature turned off since it ran is still rolled back. The columns they add to the users table carry a comment, so rolling back drops only those, never a column the table already had. SQLite and SQL Server keep no comments: there, rolling back drops every column of that name. The tables keep the user's key as a string, so integer, UUID and ULID keys all work.

## Commands

| Command | |
| --- | --- |
| `guardian:prune` | Deletes what the tables of the plugins no longer need, every day ([Configuration](#configuration)) |
| `guardian:sign-out` | Signs users out everywhere ([Signing a user out everywhere](users.md#signing-a-user-out-everywhere)) |
| `guardian:cache-components` | Caches the Livewire components of each fortress, for production |
| `guardian:clear-cached-components` | Deletes that cache |

The ones about users take `--fortress=` for the users of another fortress (an id nobody registered throws a `FortressIdException`). `guardian:sign-out` takes `--id` to find the users by key instead of by login. Their options:

| Command | Options |
| --- | --- |
| `guardian:prune` | `--days=name=N` (like `--days=plans=30`), for what a plugin prunes, instead of its config |
| `guardian:sign-out` | `--id` |

`php artisan optimize` runs `guardian:cache-components`, and `optimize:clear` the other. Run it again after a deploy, or when the config changes. The terminal always reads the components from disk.

## In production

- **Trust your proxies.** Rate limits count per IP: behind a load balancer or Cloudflare, configure `trustProxies()` in `bootstrap/app.php`, or every visitor shares the same limit.
- **Use a shared cache store** (redis, database...) for `guardian.cache_store`, so the rate limits hold across servers.
- **Morph map.** The tables of the plugins keep the morph alias of the user model (`Relation::morphMap()`), or its class name without one. Add an alias before renaming or moving a user model, so its rows follow it.
