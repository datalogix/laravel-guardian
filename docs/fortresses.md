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

Presets configure only Guardian: they add no middleware and no [plugin](plugins.md). Plugins are added with `plugin()`, with their own options:

```php
Fortress::make()->product()->default()->plugin(PlansPlugin::make(trial: true));
```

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

An id has only letters, digits, `-` and `_`, as it goes into route names and middleware parameters. The id `guard` is reserved: Guardian keeps what the fortresses of a guard share in the session under `guardian.guard.`, beside the `guardian.{id}.` of each fortress. A `FortressIdConfigurationException` is thrown when an id is longer than 20 characters, has other characters or is reserved, or a fortress is registered without any; two fortresses with the same id throw a `FortressRegistryConfigurationException`. A preset gives its id only while the fortress has none, and `id()`, like the id passed to a preset, replaces the one set before.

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

`setCurrentFortress($fortress)` sets the current one without restoring it, and `bootCurrentFortress()` dispatches [`ServingGuardian`](#lifecycle) for it, once: the `SetUpFortress` middleware of the routes of a fortress calls both.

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

Links are built on the domain of the request, or the first one of the fortress when the host isn't one of them (see [trusting your hosts](#in-production)). A job queued during a request carries its fortress and domain, so the e-mails it sends link to the same host. `Guardian::getCurrentDomain($default)` gives that domain (the one of `setCurrentDomain()`, as for a queued job, else `$default` on the console and the host of the request otherwise).

After logging in, users go to the page they asked for, or to the home URL: by default the URL of the fortress, its path on the domain of the request when it is one of the fortress's, else on its first domain. Choose another one with a URL or a closure, given the fortress:

```php
->homeUrl('/dashboard')
->homeUrl(fn () => route('dashboard'))
```

Like the other options, `null` keeps the one set before; `withoutHomeUrl()` goes back to the path of the fortress.

## Pages and routes

Most features take the same options to change their page:

- `routeAction`: the controller or Livewire component of the page, or `false` to turn the page off. A page turned off stays off when the method is called again without it: to turn it back on, give the controller or component. A Livewire component may extend the bundled one, like `Datalogix\Guardian\Framework\Livewire\Pages\Login`: its `mount()` and `submit()` declare no return type, so an override may leave it out too;
- `routeSlug`: its path (`login`, `forgot-password`...);
- `routeName`: its route name;
- `response`: the `Responsable` returned once the action of the page is done, like `LoginResponse` (listed below), or a closure returning the class or an instance;
- `maxAttempts`: how many attempts each minute, or `false` (or anything below 1) for no limit. On a page with a form it counts the attempts of its action; on `logout()` and the verify link of `emailVerification()`, the requests;
- `layout`: the layout of the page (Livewire only, see [Layouts](#layouts));
- `aliases` (on `login()`, `registration()`, `logout()` and `passwordConfirmation()`, `forgotPasswordAliases` on `passwordReset()` and `promptAliases` on `emailVerification()`; not the reset-password page nor the verify link, whose signed URLs a redirect from another path would break): other paths that redirect to the page, keeping the query, like `['sign-in']` for `/login`. None by default. The redirect is a 307, so a post to the alias of `logout()` stays a post; an alias on the path of another page fails like two pages on one path, and one on its own path throws a `FeatureConfigurationException`. A feature of a plugin takes them through `configure(aliases: [...])`.

`logout()` has no `layout`, as it shows no page, nor has the verify link of `emailVerification()`.

By default, the features take these paths and route names; on a fortress that isn't the default, or with several domains, the names get a prefix (see [Id, default and guard](#id-default-and-guard) and [Domains and paths](#domains-and-paths)):

| Feature                  | Paths                                                                | Route names                                                        |
| ------------------------ | -------------------------------------------------------------------- | ------------------------------------------------------------------ |
| `login()`                | `login`                                                              | `auth.login`                                                       |
| `registration()`         | `register`                                                           | `auth.register`                                                    |
| `logout()`               | `logout`                                                             | `auth.logout`                                                      |
| `passwordReset()`        | `forgot-password`, `reset-password/{token?}`                         | `auth.password.forgot`, `auth.password.reset`                      |
| `passwordConfirmation()` | `confirm-password`                                                   | `auth.password.confirm`                                            |
| `emailVerification()`    | `email-verification/prompt`, `email-verification/verify/{id}/{hash}` | `auth.email-verification.prompt`, `auth.email-verification.verify` |

Features with two pages prefix them, like `passwordReset(forgotPasswordRouteSlug: ..., resetPasswordRouteSlug: ...)` or `emailVerification(promptRouteSlug: ..., verifyRouteSlug: ...)`:

```php
->login(routeSlug: 'enter', maxAttempts: 10)
->registration(routeAction: false)
->logout(aliases: ['sign-out'])
```

A `response` of your own can flash a message with `Datalogix\Guardian\Support\Status::flash('Welcome back, :name!', 'success', ['name' => $user->name])`. The message is a translation key, translated by the front-end adapter: don't pass it through `__()`, and give its placeholders as the third argument. A line with plural forms is the exception: choose it with `trans_choice()` first, as `EmailVerificationPromptResponse` does, since `__()` has no plural and leaves an already translated line as it is.

The responses are in `Datalogix\Guardian\Http\Responses`: `LoginResponse` and `RegisterResponse` send the user to the page of the first unmet [logged-in requirement](writing-plugins.md#logging-in), or else the intended page; `ForgotPasswordResponse` flashes the status (`danger` when a fortress revealing accounts found none, or a link was asked for too soon) and goes back to the forgot-password page; `ResetPasswordResponse` flashes it and goes where users log in; `ConfirmPasswordResponse` and `VerifyEmailResponse` go to the intended page; `EmailVerificationPromptResponse` flashes whether the link was sent, or how long to wait, and returns `null`, which stays on the page; `LogoutResponse` goes where users log in. Without an intended page, or a place to log in, they go home.

### Actions

What a page does is an action of `Datalogix\Guardian\Actions`, made through the container: bind another one to change it for every front-end. The pages with a form validate with the static `rules()` of their action first, so a subclass adding a rule asks for that field too. Its protected methods that need the fortress get it first, like `Login::retrieveUser($fortress, $credentials)`:

```php
use Datalogix\Guardian\Actions\Register;

$this->app->bind(Register::class, MyRegister::class);
```

| Page                        | Action                  | Called with                                                                                                                                                                  |
| --------------------------- | ----------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `login`                     | `Login`                 | `(array $data, bool $remember)`, with `identifier` and `password`; returns a `PostAuthenticationFlowResult`                                                                  |
| `register`                  | `Register`              | `(array $data)`, with `name`, `identifier`, `email` when `Register::asksEmail()`, `password`, `password_confirmation` and `fields`; returns a `PostAuthenticationFlowResult` |
| `forgot-password`           | `ForgotPassword`        | `(array $data)`, with `identifier`; returns the status of the password broker, or `ForgotPassword::GENERIC_STATUS` unless the fortress reveals accounts                      |
| `reset-password`            | `ResetPassword`         | `(array $data)`, with `token`, `identifier`, `password` and `password_confirmation`; returns the status                                                                      |
| `confirm-password`          | `ConfirmPassword`       | `(array $data)`, with `password`                                                                                                                                             |
| `email-verification-prompt` | `SendVerificationEmail` | `(Model $user)`; returns whether it was sent, or throws an `EmailVerificationException` (with its `seconds`) once the limit of the prompt is reached                         |
| the verify link             | `VerifyEmail`           | `(EmailVerificationRequest $request)`                                                                                                                                        |
| `logout`                    | `Logout`                | `()`                                                                                                                                                                         |

Each page has a URL helper named after its feature, `get{Feature}Url()`, `null` when the page is off: `Guardian::getLoginUrl()`, `getLogoutUrl()`, `getRegisterUrl()`, `getForgotPasswordUrl()`, `getConfirmPasswordUrl()` and `getEmailVerificationPromptUrl()`; a plugin names its own the same way, like `PlansPlugin::get()->getPlanChoiceUrl()`. The links e-mailed to a user are built for that user, with `getResetPasswordUrl($token, $user)` and `getVerifyEmailUrl($user)`. `Guardian::getLoginUrl()` is where to send guests: the login page, or, when it is off, the first [fallback of a plugin](writing-plugins.md#logging-in).

Laravel's `auth` middleware sends guests to the `login` route, which Guardian doesn't define. While the application has none, Guardian sends them to the `getLoginUrl()` of a fortress of the guard the route authenticates with, like the `admin` fortress for `auth:admin` (the current fortress first, when several share that guard), or else of the current or default fortress. A destination the application gives, like `redirectGuestsTo()` in `bootstrap/app.php` or a route named `login`, wins.

The logout route accepts any method, GET included, so a plain link logs out. A GET (or HEAD) skips the CSRF check that a POST, like a form with `@csrf`, gets: a GET from another site can log users out. It logs out only a user logged in to that fortress (with Inertia, it also clears the encrypted history; a logout made by an Inertia request becomes a full page visit), then sends them where users log in: a guest there keeps the session of another fortress, and only a login left waiting on a step of that fortress starts over. To accept POST only, give `logout()` a controller that refuses the others:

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

To add routes of your own to the fortress, under its path, middleware and route name prefix, use `routes($name, ...)`. `authenticatedRoutes()` adds the middleware of the logged-in pages too, those of [`authenticatedMiddleware()`](#middleware): `Authenticate`, `AuthenticateSession`, the [logged-in requirements](writing-plugins.md#logging-in) (the e-mail verification among them) and what the application and the plugins add. Link to them with `$fortress->route()`:

```php
->authenticatedRoutes('dashboard', fn () => Route::get('dashboard', Dashboard::class)->name('dashboard'))

Guardian::getFortress('admin')->route('dashboard');
```

The callbacks run while the routes of the fortress are kept apart from those of the application, to check them for duplicates: in one, `route()`, `Route::has()` and `Route::getRoutes()` only see the routes of the fortress registered so far. Look up the others in the page or the controller, once every route is registered.

## Middleware

Every route of a fortress gets the `guardian.middleware` config (`['web']`), then the ones of `middleware()`. The logged-in pages also get the middleware of `authenticatedMiddleware($name, $middleware)`, kept in order by name: Guardian's `Authenticate` (`authenticate`) and `AuthenticateSession` (`authenticate-session`), then the [logged-in requirements](writing-plugins.md#logging-in) (`authenticated-requirements`), like the e-mail verification. A new one goes last, after the requirements, unless `before` or `after` places it, like `before: 'authenticated-requirements'` for a check of the application that runs before them, on the exempt pages too (see [plugins](writing-plugins.md#logging-in)); one of the same name takes the place of the first, and `withoutAuthenticatedMiddleware($name)` removes one. Placing one next to a name the fortress never had throws a `MiddlewareConfigurationException`, and so does replacing or removing `authenticated-requirements`: each requirement is removed with `withoutAuthenticatedRequirement($name)` (the e-mail verification with `emailVerification(isRequired: false)`). `withoutMiddleware()` removes any middleware, from both, but the requirements and the persistent middleware:

```php
->middleware([HandleInertiaRequests::class])
->authenticatedMiddleware('subscribed', EnsureSubscribed::class, before: 'authenticated-requirements')
->withoutAuthenticatedMiddleware('authenticate-session')
```

`guardian.middleware` set to `null` or `[]` gives none. Without `web` the pages lose their session and CSRF protection, and without `Authenticate` the logged-in pages are open to guests.

Livewire runs the middleware of a page again on each of its requests only when it is persistent. Pass `isPersistent: true` (to `authenticatedMiddleware()` too, given a name rather than a closure, or it throws a `MiddlewareConfigurationException`), or use `persistentMiddleware()` for one already there:

```php
->middleware([EnsureTenant::class], isPersistent: true)
->persistentMiddleware([EnsureTenant::class])
```

Give it before the fortress is registered, in the chain or in a plugin's `register()` (`setUp()` with `AbstractPlugin`): once registered, Livewire has taken them, and adding one throws a `FrameworkConfigurationException`. A persistent middleware may be an alias or take parameters, like `'tenant:strict'`: Livewire gets its class, and runs it again as the route of the page gives it. A middleware group, nested ones included, gives Livewire the classes it holds.

## Front-ends

**Livewire** is the default (`guardian.framework`, or `GUARDIAN_FRAMEWORK=inertia`); a value that is neither throws a `FrameworkConfigurationException`. These are the only front-ends: a plugin brings pages for both, and an application wanting another one gives each feature a [route action](#pages-and-routes) of its own. To change the pages of a fortress, point it to a folder of views; pages missing from it keep the bundled ones:

```php
Fortress::make()->livewire(views: 'admin.auth')->admin();
```

The bundled views and layouts come in two sets: built with `datalogix/tallkit` when it is installed, and in plain Blade otherwise. `LivewireAdapter::useTallkit(false)` in the `register()` of a provider keeps the plain Blade set with tallkit installed (`true` only with tallkit installed, to undo a `false`, like in tests; `null` detects it again). The plain Blade ones (`resources/views/blade`) have the markup and the Tailwind classes of the Inertia pages: add the folder of the views to the sources of Tailwind (`@source "../../vendor/datalogix/laravel-guardian*/**/*.blade.php";`) and give its entry point to `guardian.livewire.assets` (`['resources/css/app.css']`), which their layouts load with `@vite` once built (`npm run build`, or while `npm run dev` runs: until then the pages show unstyled); or publish them and style them your way. The mask of an identifier (like a CPF's) is applied with the `x-mask` of Alpine, which Livewire brings.

**Inertia** ships default pages for Vue and React. Add your `HandleInertiaRequests` middleware and publish the pages:

```php
Fortress::make()->inertia()->product()->default()->middleware([HandleInertiaRequests::class]);
```

```bash
php artisan vendor:publish --tag=guardian-inertia-vue    # or guardian-inertia-react
```

They are published to `resources/js/pages/Guardian`, and need `@inertiajs/vue3` or `@inertiajs/react` 2 or 3, with Vue 3.5 or React 19.

The components are `Guardian/Login`, `Guardian/Register`... Change the folder with `folder`, or name the component of some pages with `pages`, by their [keys](#page-keys):

```php
->inertia(folder: 'Admin/Auth', pages: ['login' => 'Admin/Login'])
```

Calling `inertia()` or `livewire()` again keeps the options given before, adding the new `pages` to them; choosing the other front-end starts over.

Each page gets the URLs it posts to under `endpoints`, like `endpoints.submit`.

## Layouts

The Livewire pages use the `simple` layout, or `split`. Change it for every page, for one, or only for the pages of a logged-in user's account, to put them in the layout of your application, with its menu:

```php
use Datalogix\Guardian\Framework\Livewire\Layout;

Fortress::make()->product()
    ->layout(Layout::Split)
    ->layoutForPage('login', Layout::Simple)
    ->authenticatedLayout('layouts.app');
```

`layout(null)` and `authenticatedLayout(null)` keep the layout set before; `withoutLayout()`, `withoutAuthenticatedLayout()` and `withoutLayoutForPage($page)` remove one. `authenticatedLayout()` is for the pages of a logged-in user, those whose feature says so (`usesAuthenticatedLayout()`): those of the plugins, like the account pages. Such a page shown during login keeps the login layout.

A layout of your own gets the page in `$slot`, the title of the browser tab in `$title` (`null` for the name of the application alone), the page key in `$page`, and the `pageProps()` of the page as variables. The `split` layout leaves its side panel to you: publish the views (`--tag=guardian-views`) and fill it in `resources/views/vendor/guardian/layouts/split.blade.php`.

Layouts, and the `layout` options of each feature, only apply to the Livewire pages. An Inertia fortress that sets one fails on boot: its pages choose their own. The Inertia pages of a logged-in user, those of the plugins, use the bundled `AuthenticatedLayout` component, which wraps the login `AuthLayout`: after publishing the pages, replace it with the layout of your application.

### Page keys

`layoutForPage()` and `inertia(pages: [...])` take the key of a page:

| Feature                     | Keys                                |
| --------------------------- | ----------------------------------- |
| `login()`, `registration()` | `login`, `register`                 |
| `passwordReset()`           | `forgot-password`, `reset-password` |
| `passwordConfirmation()`    | `confirm-password`                  |
| `emailVerification()`       | `email-verification-prompt`         |

## Lifecycle

On every request to one of its routes, before the page runs, a fortress dispatches `ServingGuardian` with the `fortress`, which `Guardian::serving()` listens to:

```php
Guardian::serving(fn (ServingGuardian $event) => View::share('brand', $event->fortress->getId()));
```

When the application boots, before any fortress does, Guardian checks them all and throws on a configuration that can't work. In the terminal it checks them in every command but those that repair or set up the application (`config:*`, `cache:clear`, `optimize:clear`, `route:clear`, `view:clear`, `package:discover`, `vendor:publish`); on the web, only while developing (`app.debug` on, or an environment other than `production`) and without cached routes, which `route:cache` checked:

- `FortressRegistryConfigurationException`: no fortress was registered (not in the terminal, so Artisan still runs right after installing), or no default fortress or several;
- `RouteConfigurationException`: a domain that isn't a bare host (with a scheme, a port, a path or parameters) or is given twice;
- `GuardConfigurationException`: the guard isn't in `auth.guards`, the guard of a fortress logging users in (login, registration, or a plugin with `fallbackLoginUrl()`) doesn't keep them in the session;
- `PasswordResetConfigurationException`: the `passwordBroker` of `passwordReset()` isn't in `auth.passwords` (the default one included), or its provider isn't the one of the guard;
- `FrameworkConfigurationException`: the package of the front-end isn't installed, a feature has no page in the front-end, or an Inertia fortress sets a layout;
- `EmailVerificationConfigurationException`: e-mail verification is required while its prompt or verify page is off, or a fortress that creates users (registration, or a plugin with `createsUsersWhen()`) of a `MustVerifyEmail` model has no `emailVerification()`, while Laravel's `SendEmailVerificationNotification` listener would e-mail them a link to it;
- `PluginConfigurationException`: the same instance of a plugin is given to two fortresses (make one per fortress);
- `AuthenticationStepConfigurationException`: fortresses share a guard but not their authentication steps, or the same instance of an authentication step is given to two fortresses, or under two names in one fortress (make one per fortress and name: a step keeps the fortress it was made with);
- `PrunableConfigurationException`: two fortresses have prunables of the same name but different classes, or of one class configured differently;
- `LoginConfigurationException`: fortresses of the same users and guard with a login page pause accounts with another `maxAttemptsPerAccount` or `accountDecaySeconds`, or one of them doesn't pause them, while they share the pause;
- `PasswordConfirmationConfigurationException`: a plugin turns on a page that asks for the password to be confirmed first, like changing the e-mail, on a fortress without `passwordConfirmation()`, or a fortress whose guard is not the default one asks for it with Laravel's `password.confirm` (or another middleware than Guardian's), whose confirmation every guard shares;
- `FeatureConfigurationException`: two features have the same page key;
- `IdentifierConfigurationException`: the `mask` of the `field()` of the identifier has no token (`9`, `a` or `*`), like the name of a tallkit preset;
- `IdentifierConfigurationException`, only in the terminal and not in `migrate*` and `db:*`, whose migrations may add the column: the users table has no column for the identifier of the fortress, or, when the identifier isn't the e-mail, no `email` column while a feature sends e-mails (registration, password reset, the verify page of e-mail verification, or a plugin with `sendsEmailsWhen()`).

Some are thrown as soon as the fortress is configured: an `IdentifierConfigurationException` for an `identifierType()` given a value no registered identifier has, a `LoginConfigurationException` for an `accountDecaySeconds` below 1, a `RegistrationConfigurationException` for a registration field whose name is empty or has `.` or `*`, an `AuthenticationStepConfigurationException` for an `authenticationStepTimeoutSeconds()` below 1 or a step placed `before` or `after` one the fortress never had (an `AuthenticatedRequirementConfigurationException` for a requirement), and a `FeatureConfigurationException` for a feature added twice, a class given to `feature()` that isn't a feature or extends one of Guardian's (use `replaceFeature()`), a replacement that doesn't extend the feature it replaces, or an instance of a feature replaced with `replaceFeature()` that isn't of the replacement; `getFeature()` throws one for a feature the fortress doesn't have.

Two fortresses with the same id throw a `FortressRegistryConfigurationException` as soon as the second is registered, in every environment, and so does a fortress without a front-end of its own (`livewire()` or `inertia()`) while `guardian.framework` isn't one, with a `FrameworkConfigurationException`. Others are thrown whenever the routes are registered (so in production too, without `route:cache`): a `FortressRegistryConfigurationException` when two fortresses register the same route (method, domain and path: give one its own `path()` or `domain()`); and a `RouteConfigurationException` when a fortress registers the same route or route name twice (give one its own `routeSlug:`, or `routeName:` for a name), or takes the method, domain and path of a route the application registered before it (give the fortress its own `path()` or `domain()`, or move the route of the application) or its name (rename the route of the application).

Creating an account (registration) and saving a new password run in a database transaction, on the connection of the user model. When `guardian.database_connection` is another connection, both get a transaction and a failure rolls both back, but they commit one after the other, not atomically. Turn it off with `databaseTransactions(false)`, or a closure read each time, which gets the fortress. A plugin saving data with the user runs it in the same way with `$fortress->wrapInDatabaseTransaction(fn () => ...)`.

Registering an enum of account events or identifiers that doesn't implement the contract, isn't backed by strings, or whose value another one has, throws an `EnumRegistrationConfigurationException`; a migration finding a table of its name without its columns, or a migration adding user columns not finding a users table, a `TableConfigurationException`. Every exception of Guardian extends `Datalogix\Guardian\Exceptions\GuardianException`, and those of a configuration that cannot work, like all of the above, extend `ConfigurationException`. The errors of the forms are the exception: they extend Laravel's `ValidationException`, to show under their field (`LoginException`, `RegistrationException`, `PasswordResetException`, `PasswordConfirmationException` and `PasswordChangeException`). A plugin added twice to a fortress, or given positional arguments in `make()`, which the container would drop, throws a `PluginConfigurationException` at once. `Guardian::forgetUser()` given a user that was never saved throws an `UnsavedUserException`. Of the errors of the forms, only `PasswordConfirmationException` and `PasswordChangeException` can be extended, for the plugins: their factories return the class they are called on, with the message under `password` (`PasswordChangeException::rateLimited($seconds, $field)` takes another field, like `current_password`), and a refusal for a password not confirmed recently extends `PasswordConfirmationException`, so `Guardian::redirectToPasswordConfirmation()` takes it. The other concrete exceptions are `final`.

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
- **Trust your hosts.** A fortress without `domain()` builds the links of its e-mails on the host of the request, like the reset link: a request with a forged `Host` would e-mail a valid token pointing elsewhere. Configure `trustHosts()` in `bootstrap/app.php`, or give the fortress its `domain()`. `php artisan about` warns of a fortress that sends e-mails with neither.
- **Use a shared cache store** (redis, database...) for `guardian.cache_store`, so the rate limits hold across servers.
- **Morph map.** The tables of the plugins keep the morph alias of the user model (`Relation::morphMap()`), or its class name without one. Add an alias before renaming or moving a user model, so its rows follow it.
