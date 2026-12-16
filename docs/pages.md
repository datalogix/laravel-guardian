# Pages and routes

Each feature is turned on, and configured, by its method. Most take the same options to change their page:

- `routeAction`: the controller or Livewire component of the page, or `false` to turn the page off. A page turned off stays off when the method is called again without it: to turn it back on, give the controller or component. A Livewire component may extend the bundled one, like `Datalogix\Guardian\Framework\Livewire\Pages\Login`: its `mount()` and `submit()` declare no return type, so an override may leave it out too.
- `routeSlug`: its path (`login`, `forgot-password`...).
- `routeName`: its route name.
- `response`: the `Responsable` returned once the action of the page is done, like `LoginResponse` (listed below), or a closure returning the class or an instance.
- `maxAttempts`: how many attempts each minute, or `false` (or anything below 1) for no limit. On a page with a form it counts the attempts of its action; on `logout()` and the verify link of `emailVerification()`, the requests.
- `layout`: the layout of the page (Livewire only, see [Layouts](front-ends.md#layouts)).
- `aliases`: other paths that redirect to the page, keeping the query, like `['sign-in']` for `/login`. None by default.

A feature with two pages prefixes them with the name of the page, like `passwordReset(forgotPasswordRouteSlug: ..., resetPasswordRouteSlug: ...)` or `emailVerification(promptRouteSlug: ..., verifyRouteSlug: ...)`:

```php
->login(routeSlug: 'enter', maxAttempts: 10)
->registration(routeAction: false)
->logout(aliases: ['sign-out'])
```

## Options of each feature

The paths, route names and limits by default, and the options each feature has besides those above. On a fortress that isn't the default, or with several domains, the route names get a prefix (see [Id, default and guard](fortresses.md#id-default-and-guard) and [Domains and paths](fortresses.md#domains-and-paths)):

| Method                   | Paths                                                                | Route names                                                        | `maxAttempts` (a minute)                                        | Its own options                                                                                                                                                       |
| ------------------------ | -------------------------------------------------------------------- | ------------------------------------------------------------------ | --------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `login()`                | `login`                                                              | `auth.login`                                                       | 5, per IP address and identifier                                | `maxAttemptsPerAccount` (`false`: no limit per account) and `accountDecaySeconds` (`3600`), see [failed attempts](login.md#failed-attempts)                           |
| `registration()`         | `register`                                                           | `auth.register`                                                    | 2                                                               | Fields of your own with `registrationField()`, see [registration](login.md#registration)                                                                              |
| `logout()`               | `logout`                                                             | `auth.logout`                                                      | `false`                                                         | No `layout`, as it shows no page                                                                                                                                      |
| `passwordReset()`        | `forgot-password`, `reset-password/{token?}`                         | `auth.password.forgot`, `auth.password.reset`                      | 3 (`forgotPasswordMaxAttempts`), 5 (`resetPasswordMaxAttempts`) | `passwordBroker` (`null`: the default one) and `revealsAccounts` (`false`), see [password reset](passwords.md#password-reset); no `resetPasswordAliases`              |
| `passwordConfirmation()` | `confirm-password`                                                   | `auth.password.confirm`                                            | 5, per user                                                     | `middlewareName` (Guardian's `RequirePassword`), see [password confirmation](passwords.md#password-confirmation)                                                      |
| `emailVerification()`    | `email-verification/prompt`, `email-verification/verify/{id}/{hash}` | `auth.email-verification.prompt`, `auth.email-verification.verify` | 5 (`promptMaxAttempts`, per user), 5 (`verifyMaxAttempts`)      | `isRequired` (`true`) and `promptMaxAttemptsPerHour` (`10`, per user), see [e-mail verification](login.md#e-mail-verification); no `verifyLayout` nor `verifyAliases` |

About `aliases`:

- The reset-password page and the verify link take none: a redirect from another path would break their signed URLs.
- The redirect is a 307, so a post to the alias of `logout()` stays a post.
- An alias on the path of another page fails like two pages on one path, and one on its own path throws a `FeatureConfigurationException`.
- A feature of a plugin takes them through `configure(aliases: [...])`.

A `response` of your own can flash a message with `Datalogix\Guardian\Support\Status::flash('Welcome back, :name!', 'success', ['name' => $user->name])`. The message is a translation key, translated by the front-end adapter: don't pass it through `__()`, and give its placeholders as the third argument. A line with plural forms is the exception: choose it with `trans_choice()` first, as `EmailVerificationPromptResponse` does, since `__()` has no plural and leaves an already translated line as it is.

The responses are in `Datalogix\Guardian\Http\Responses`. Without an intended page, or a place to log in, they go home:

- `LoginResponse` and `RegisterResponse` send the user to the page of the first unmet [logged-in requirement](writing-plugins.md#logging-in), or else the intended page.
- `ForgotPasswordResponse` flashes the status (`danger` when a fortress revealing accounts found none, or a link was asked for too soon) and goes back to the forgot-password page.
- `ResetPasswordResponse` flashes it and goes where users log in.
- `ConfirmPasswordResponse` and `VerifyEmailResponse` go to the intended page.
- `EmailVerificationPromptResponse` flashes whether the link was sent, or how long to wait, and returns `null`, which stays on the page.
- `LogoutResponse` goes where users log in.

## Actions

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

Each page has a URL helper named after its feature, `get{Feature}Url()`, `null` when the page is off: `Guardian::getLoginUrl()`, `getLogoutUrl()`, `getRegisterUrl()`, `getForgotPasswordUrl()`, `getConfirmPasswordUrl()` and `getEmailVerificationPromptUrl()`; a plugin names its own the same way, like `PlansPlugin::get()->getPlanChoiceUrl()`. The links e-mailed to a user are built for that user (see [links in e-mails](fortresses.md#links-in-e-mails)). `Guardian::getLoginUrl()` is where to send guests: the login page, or, when it is off, the first [fallback of a plugin](writing-plugins.md#logging-in).

Laravel's `auth` middleware sends guests to the `login` route, which Guardian doesn't define. While the application has none, Guardian sends them to the `getLoginUrl()` of a fortress of the guard the route authenticates with, like the `admin` fortress for `auth:admin` (the current fortress first, when several share that guard), or else of the current or default fortress. A destination the application gives, like `redirectGuestsTo()` in `bootstrap/app.php` or a route named `login`, wins.

The logout route accepts any method, GET included, so a plain link logs out. A GET (or HEAD) skips the CSRF check that a POST, like a form with `@csrf`, gets: a GET from another site can log users out.

It logs out only a user logged in to that fortress, then sends them where users log in: a guest there keeps the session of another fortress, and only a login left waiting on a step of that fortress starts over. With Inertia, it also clears the encrypted history, and a logout made by an Inertia request becomes a full page visit.

To accept POST only, give `logout()` a controller that refuses the others:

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

Every route of a fortress gets the `guardian.middleware` config (`['web']`), then the ones of `middleware()`.

The logged-in pages also get the middleware of `authenticatedMiddleware($name, $middleware)`, kept in order by name: Guardian's `Authenticate` (`authenticate`) and `AuthenticateSession` (`authenticate-session`), then the [logged-in requirements](writing-plugins.md#logging-in) (`authenticated-requirements`), like the e-mail verification.

- A new one goes last, after the requirements, unless `before` or `after` places it, like `before: 'authenticated-requirements'` for a check of the application that runs before them, on the exempt pages too (see [plugins](writing-plugins.md#logging-in)).
- One of the same name takes the place of the first, and `withoutAuthenticatedMiddleware($name)` removes one.
- Placing one next to a name the fortress never had throws a `MiddlewareConfigurationException`, and so does replacing or removing `authenticated-requirements`: each requirement is removed with `withoutAuthenticatedRequirement($name)` (the e-mail verification with `emailVerification(isRequired: false)`).
- `withoutMiddleware()` removes any middleware, from both, but the requirements and the persistent middleware:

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
