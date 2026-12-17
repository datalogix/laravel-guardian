# Writing a plugin

A plugin implements `Datalogix\Guardian\Contracts\Plugin`. `Datalogix\Guardian\AbstractPlugin` gives `make()`, `get()`, `for($fortress)`, keeps the fortress the plugin is added to (`$this->fortress`, `getFortress()`) and applies the options of `make()`:

```php
use Datalogix\Guardian\AbstractPlugin;
use Datalogix\Guardian\Fortress;

class PlansPlugin extends AbstractPlugin
{
    protected bool $trial = false;

    public function getId(): string
    {
        return 'plans';
    }

    protected function setUp(Fortress $fortress): void
    {
        $fortress
            ->feature(PlansFeature::class)
            ->authenticatedPage('plans', 'Plans', order: 35)
            ->migration(__DIR__.'/../database/migrations/2026_06_01_000000_create_plans_table.php', fn () => $this->isEnabled());

        $this->getPlansFeature()->configure();
    }

    public function configure(?bool $plans = null, ?string $plansRouteSlug = null, ?bool $trial = null): static
    {
        $this->configureFeature($this->getPlansFeature(), $plans, routeSlug: $plansRouteSlug);
        $this->trial = $trial ?? $this->trial;

        return $this;
    }

    public function isEnabled(): bool
    {
        return $this->getPlansFeature()->isEnabled();
    }

    public function getPlansFeature(): PlansFeature
    {
        return $this->fortress->getFeature(PlansFeature::class);
    }
}
```

- `getId()` is unique within a fortress: adding two plugins with the same ID throws a `PluginConfigurationException`.
- `register($fortress)` runs when the plugin is added, so what comes next in the chain can use or take back what it added, like `->withoutAuthenticatedPage('plans')`. The ID of the fortress may not be set yet. In `AbstractPlugin` it keeps the fortress, calls `setUp($fortress)`, where the plugin adds its features and their defaults, and then `configure()` with the options given to `make()`: what reads an option later does it in a closure, like the `when` of `migration()`.
- `configure()` is the plugin's own, its options named arguments that change only what is given (`null` keeps the current value), so `PlansPlugin::get()->configure(trial: true)` works later too. `configureFeature($feature, $enabled, $routeAction, $routeSlug, $routeName, $response, $maxAttempts, $layout, $aliases)` is for the options of a page: `$enabled` turns it on or off (`false` wins over `$routeAction`), any other option turns it on too, and with nothing given it stays as it is.
- `validate($fortress)` runs once every fortress is registered: throw on a configuration that cannot work.

`make()` resolves the plugin through the container: the named arguments its constructor takes go to it, so it may also ask for services, and the others to `configure()`. Positional arguments, and one neither takes, throw a `PluginConfigurationException`. What is not about one fortress, like bindings, listeners or publishing files, goes in the service provider of the package.

`isEnabled()` tells whether what the plugin does is on in its fortress, `true` by default: a plugin whose page is all it does returns whether the page is on. `PlansPlugin::enabledFor($fortress)` is whether the fortress has the plugin and it is on, `PlansPlugin::enabledAnywhere()` whether it is on in any fortress registered, for a listener added once the application booted (`$this->app->booted(fn () => PlansPlugin::enabledAnywhere() && ...)`), and `PlansPlugin::tryFor($fortress)` is the plugin of the fortress, or `null` without it (`PlansPlugin::tryFor($fortress)?->getPlansUrl()`).

## Conventions

The plugins of Guardian follow these, so their options read the same everywhere; a plugin of your own should too:

- **Options of a page** start with its key in camelCase, even when the plugin has a single page: `deleteAccount` turns the `delete-account` page on or off (`?bool`; only the `acceptTerms` of the privacy plugin takes the documents that turn it on), and `deleteAccountRouteAction`, `deleteAccountRouteSlug`, `deleteAccountRouteName`, `deleteAccountResponse`, `deleteAccountMaxAttempts`, `deleteAccountLayout` and `deleteAccountAliases` go to `configureFeature()`, in that order.
- **Options left out**: `Response` and `MaxAttempts` are left out of a page that posts nothing, `Layout` and `Aliases` out of routes without a page of their own (like the redirects of the OAuth plugin), and the toggle and `RouteAction` out of a page that is part of another one (like completing an OAuth registration).
- **Other options**: one about what only one page does carries its prefix too (`profileLocales`, `twoFactorChallengeExpireSeconds`); the others are plain (`providers`, `mode`).
- **Durations** end with their unit: `Seconds`, `Minutes`, `Hours` or `Days` in an option (`linkExpireMinutes`, `passwordExpireDays`), `_seconds`, `_minutes`, `_hours` or `_days` in a config key or environment variable (`data_export.expire_hours`, `GUARDIAN_PRUNE_TRUSTED_DEVICES_DAYS`). A lifetime reads `{what}Expire{Unit}`.
- **Config** keeps the names of its tables under `tables` and of its columns under `columns`, in `config/guardian-{plugin}.php`, each key the default name without `guardian_` and without the prefix naming the plugin: `guardian-two-factor.tables.trusted_devices` (`guardian_two_factor_trusted_devices`), `guardian-two-factor.columns.secret` (`two_factor_secret`), `guardian-invitations.columns.invited_at`.
- **Migrations** are dated `2026_01_01`, each plugin numbered in a range of its own, so they run in the same order in every application: `0000xx` is kept for Guardian, then `0001xx` account, `0002xx` activity, `0003xx` br, `0004xx` devices, `0005xx` email-login, `0006xx` invitations, `0007xx` notifications, `0008xx` oauth, `0009xx` password-policy, `0010xx` privacy, `0011xx` sessions, `0012xx` two-factor and `0013xx` passkeys (like `2026_01_01_001201_create_two_factor_trusted_devices_table.php`). A plugin of another package dates its migrations another day.
- **Packages** require the PHP and `laravel/framework` versions of Guardian, suggest `livewire/livewire`, `inertiajs/inertia-laravel` and `datalogix/tallkit` like Guardian when they ship pages, and keep its `LICENSE` and the `export-ignore` list of its `.gitattributes`. The documentation of each is in the `docs/` folder of its own repository (`docs/README.md` its menu, as in Guardian), in short sentences and in the same order: Installation, what the plugin does, Options, Pages, Events, Account events, Notifications and Documentation, which links to what [every plugin shares](plugins.md#using-a-plugin) instead of repeating it: links to the docs of Guardian or of another plugin are their GitHub URLs. Its README only links to it, and tells how to test the package.

## What plugins share

Guardian also holds what plugins share:

- `AbstractPlugin`.
- The `CollectingUserData` event they add the data of a user to (`$event->addSection('plans', [...])`, one section each, named like the plugin: adding one twice throws a `LogicException`), which the plugin exporting the data dispatches and reads with `sections()`.
- `$fortress->ensurePasswordConfirmation('changeEmail')` for `validate()`, which throws a `PasswordConfirmationConfigurationException` when a page of the plugin needs `passwordConfirmation()` and the fortress doesn't have it.
- The base middleware of the page of an authentication step (`EnsurePendingAuthenticationStep`).
- `RegistersPluginFiles` for the service provider: `registerPluginFiles($name, $root)` registers the config, migrations, pages and translations of the package (see [registering them](plugin-pages.md#registering-them)).
- The [helpers](#helpers) below.
- A base to test a plugin, `Datalogix\Guardian\Testing\TestCase` (see [testing a plugin](plugin-testing.md)).

## What a plugin can add

Everything below is also open to the application itself, on its fortresses.

### Features and pages

A feature is a page or a set of routes of the fortress, a subclass of `Datalogix\Guardian\Features\Feature`. `feature()` adds one, made through the container with the fortress (`features([...])` several), and `getFeature(PlansFeature::class)` returns it. A feature added stays off until `configure()` turns it on, with its options (`configure(maxAttempts: 10)`), as the presets do for Guardian's: the plugin calls it, or leaves it to an option of its own.

`replaceFeature(LoginFeature::class, AcmeLoginFeature::class)` replaces one of Guardian for this fortress only, in any order: one a preset configured already keeps what was set; binding the class in the container replaces it for all of them. A subclass of one of Guardian's features goes through `replaceFeature()`: adding it with `feature()` throws a `FeatureConfigurationException`.

The pages of a feature are shown by the front-end of the fortress (see [pages of a plugin](plugin-pages.md)). Register their Livewire component and Inertia controller by their key, in the service provider or in `setUp()`:

```php
use Datalogix\Guardian\Enums\Framework;

Guardian::registerPages(Framework::Livewire, ['plans' => Plans::class]);
Guardian::registerPages(Framework::Inertia, ['plans' => PlansController::class]);
```

A page registered for a key Guardian has wins over the bundled one. The Inertia pages translate their texts with `t()`: register the lines they use, a JSON list or its path, so they reach the page translated:

```php
Guardian::registerPageLines(__DIR__.'/../resources/lines.json');
```

A path that doesn't exist throws a `FrameworkConfigurationException` when registered; a file that isn't a JSON list of lines, on the first page shown.

An Inertia page is the component of its key in studly case, under the folder of the fortress: `Guardian/PlanChoice` for `plan-choice`. `Guardian::registerPages(Framework::Inertia, [...], componentNames: ['oauth-connections' => 'OAuthConnections'])` gives another name.

`pageProps($page, $name, fn (string $page, Fortress $fortress) => [...])` adds data to a page: the variables of its Livewire view and layout, or the props of its Inertia page. It is called on each render, and wins over the data of the page itself. `*` adds to every page, before the props of each one.

`slot($place, $name, livewire: ..., inertia: ...)` adds to a place of the pages: `{page}.top` is above the title, `{page}.before` under the title, above the content of the page, and `{page}.after` below it, above the links at the bottom, like `login.after` under the form of logging in and above "Don't have an account?". `*` is every page, like `*.top`.

- With Livewire, a view, which gets the page key as `$page` (its other data comes from `pageProps()`), or a closure returning HTML, given the page key.
- With Inertia, the name of a component published to the `slots` folder next to the pages, which reads the props of the page. `getInertiaSlots($page)` gives the components of a page by place, like the `slots` prop of an Inertia page that shows the slots of another, as the page completing a registration with a social account shows those of `register.fields`.
- A slot without its component logs a warning in the browser console, once per page.

The closures a plugin gives the fortress get it as their last argument, but the Livewire closure of `slot()`, given the page key only.

Everything a plugin adds has a name, so the application can take it back: one of the same name takes the place of the first, and a `without*` method removes it, like `withoutPageProps('login', 'oauth')`, `withoutSlot('login.after', 'oauth')`, `withoutBeforeLogin($name)`, `withoutAfterLogin($name)`, `withoutRoutes($name)`, `withoutAuthenticatedRoutes($name)`, `withoutNewPasswordRules()`, `withoutSavingPassword()`, `withoutPasswordVerified()`, `withoutLoginContext()`, `withoutLoginDetails()`, `withoutLogoutWarning()`, `withoutFallbackLoginUrl()`, `withoutUserCreation()`, `withoutEmailSending()` and `withoutMigration($path)`. The conditions of the core can be removed the same way, like `withoutEmailSending('password-reset')`.

`registrationField($name, $rules, save: ...)` adds a field to the registration form, its input in the `register.fields` slot, like a checkbox to accept terms (see [registration](login.md#registration)).

`authenticatedPage($page, $label, order: 100, isDangerous: false)` lists a page in the [menu of a logged-in user](users.md#pages-of-a-logged-in-user), and `withoutAuthenticatedPage($page)` removes one. A feature whose `usesAuthenticatedLayout()` returns `true` gets the [logged-in layout](front-ends.md#layouts).

### Logging in

Between proving who the user is and logging them in, the fortress checks its authentication steps, in order, and runs each one this login needs, one after the other.

A step extends `Datalogix\Guardian\AbstractAuthenticationStep` (or implements `Contracts\AuthenticationStep`, giving up the defaults of the methods it gains later):

- `isRequired($login)` says whether this login needs it, `start($login)` keeps in the session what its page needs, and `getResponse()` sends the user there.
- By default, `hasPendingState()` is whether the login is waiting on this step and `resolveUser()` finds the user of that login, so a step keeping nothing of its own only has an empty `clear()`.
- A step with a state of its own, like a code sent, forgets it in `clear()` and may check it in `hasPendingState()`; keep it under `sessionKey('terms.user')`, which is per fortress, as fortresses share the session and one must not finish the step of another.
- The step gets its fortress in the constructor (`$this->fortress`): use it rather than the one of the request.
- Given as a class, the step is made through the container once per request, so nothing kept on it outlives the request (under Octane or a queue worker); given as an instance, it is kept as it is.

The middleware of its page extends `Http\Middleware\EnsurePendingAuthenticationStep`, whose `stepName()` returns the name of the step (`'terms'`), found in the fortress of the request: it sends the user back to log in without a pending state, or, forgetting the login, when `canBeCompletedBy($user)` is false (by default, when `resolveUser()` finds nobody), resolving the user once, and then calls `authorize($user)`, which by default refuses with a 403 a user the fortress keeps out since logging in started.

Once its page is done, it calls `app(PostAuthenticationFlow::class)->complete('terms', $user, $details)` (with `fortress:` the fortress of the step, when it may run outside its routes) and returns `$result->toResponse(Guardian::getLoginFeature()->getResponse())`: logging in goes on with the next step it needs, or logs the user in after the last one, with the `$details` recorded with the login, like `['terms' => 'accepted']`.

- `complete()` throws an `AuthenticationStepNotPendingException` unless this login is waiting on that step for that user, so passing one step never skips the next: left uncaught, it forgets the login and sends the user back to log in, on a Livewire page of Guardian (`Framework\Livewire\Pages\Page`) too; catch it for a message of your own.
- A user the fortress no longer [lets in](fortresses.md#who-can-log-in) gets a 403 and the login is forgotten, even on a page that skips the middleware of the step.
- A login waiting on its steps for longer than `authenticationStepTimeoutSeconds()` (15 minutes by default, at least 1 second, `false` for no limit) starts over: the steps are cleared and their page sends the user back to log in.
- `findPendingLogin($fortress)` returns the login a fortress is waiting on (its `step`, its `user` as `[class, id]`, `remember`, `method`, `context`, `details` and `started_at`), or `null` once it has expired, and `abandon($fortress)` forgets it with the state of its steps.
- `forgetExpired($fortress)` forgets a login left waiting past the timeout, for a step implementing `AuthenticationStep` without `AbstractAuthenticationStep`; the middleware of a step's page calls it.

```php
->authenticationStep('terms', AcceptTermsStep::class, after: 'two-factor-challenge')
->withoutAuthenticationStep('terms')
```

A step of the same name is replaced where it is, unless `before` or `after` moves it. Placing one next to a step the fortress doesn't have throws an `AuthenticationStepConfigurationException` (next to one taken back with `withoutAuthenticationStep()`, it goes last), and giving both `before` and `after`, or placing one next to itself, a `LogicException`. `getAuthenticationStep($name)` returns one (an `AuthenticationStepConfigurationException` for a name the fortress doesn't have), and `hasAuthenticationStep($name)` tells whether the fortress has it.

A plugin logging users in its own way calls `app(PostAuthenticationFlow::class)->handle(new LoginAttempt($user, $remember, 'passkey', $context, $details))` (`fortress:` for another one than the fortress of the request), and returns `$result->toResponse(...)` of the `PostAuthenticationFlowResult` it gives (see [helpers](#helpers)). `$context` stays in the session while a step is pending, so no secrets in it. A user the fortress [keeps out](fortresses.md#who-can-log-in) gets a 403 there, before any step starts, and nothing is left pending: check `cannotAccess($user)` first to answer it another way.

The plugin tells the [account events](users.md#account-events) how it went with `Guardian::registerLoginMethod('passkey', fn (array $details) => __('Logged in with a passkey'), fn (array $details) => __('Failed login: wrong passkey'))`; the last one tells a `LoginFailed` event recorded with that `method`, which otherwise reads as a failed login. Registering a method again replaces both descriptions.

The hooks of logging in, each by name:

- `beforeLogin($name, fn (LoginAttempt $login, Fortress $fortress) => ...)` runs once every step is passed, before the user is logged in, and an exception there keeps them out.
- `afterLogin()` runs once they are logged in, after `LoggedIn` is dispatched: an exception there reaches the caller with the user already logged in.
- `loginContext($name, fn (LoginAttempt $login, Fortress $fortress) => [...])` runs once the user is logged in, before the details, and adds what it returns to the context the details, `LoggedIn` and `afterLogin()` get, like whether the browser is new to the user (`new_device`, from the [devices plugin](https://github.com/datalogix/laravel-guardian-devices/blob/main/docs/devices.md)).
- `loginDetails($name, fn (LoginAttempt $login, Fortress $fortress) => [...])` adds details to the `LoggedIn` [account event](users.md#account-events), right before it is recorded, like whether the login came from a new device: one of the same name takes the place of the first. No detail, of these or of the login, replaces its `method`. Details that are `null` are left out.

The `LoginAttempt` (`Support\Flow\LoginAttempt`) has the `user`, `remember`, `method`, `context` and `details`; `withContext([...])` gives a copy with more context. `getLoginSettings()` gives what logging in reads of the fortress, as a `Support\Flow\LoginSettings`: the `passwordVerified`, `beforeLogin`, `context`, `details` and `afterLogin` callbacks, by name, the `authenticationStepTimeoutSeconds`, and the `maxAttemptsPerAccount` and `accountDecaySeconds` of `login()`.

Fortresses on the same guard must have the same steps, in the same order, as a user logged in to one is logged in to all: otherwise validating them throws an `AuthenticationStepConfigurationException`. A plugin adding a step is added to each of them. One instance can't be a step under two names, nor of two fortresses (an `AuthenticationStepConfigurationException`): it finds the login waiting on it by its name, and keeps the fortress it was made with.

`fallbackLoginUrl($name, fn (Fortress $fortress) => ...)` is where users log in when the fortress has no login page, like a page logging in by a link: guests are sent to the first one that gives a URL, which `Guardian::getLoginUrl()` returns. Without any, a guest on a logged-in page whose home is that same page gets a 401 rather than a redirect loop.

`authenticatedRequirement($name, $when, $url)` is what a logged-in user must do before anything else, like verifying the e-mail:

- `$when` gets the user and the fortress, and is true while the user still has to do it; `$url` gets the fortress and gives the page meeting it (`null`, like while that page is off, skips the requirement rather than keep everyone out).
- Right after logging in or registering, and on every logged-in page, the first one unmet sends the user to its page (a JSON request gets a 403): checked on each request, it should be cheap.
- Its page, what it posts to (the routes under its path named after its route, like `change-password.save` for `change-password`: not the other pages under it), and the exempt pages (confirming the password, the e-mail verification prompt and link, logging out) are let through, so two requirements never send the user to each other.
- It takes `before` and `after` too (the one of Guardian is `email-verification`; placed by the rules of the steps, with an `AuthenticatedRequirementConfigurationException` for one next to a requirement the fortress doesn't have), and `withoutAuthenticatedRequirement($name)` removes one.

`authenticatedMiddleware($name, $middleware)` adds middleware to the logged-in pages and the routes of `authenticatedRoutes()`, as a name or a closure returning one or a list (see [middleware](pages.md#middleware); `withoutAuthenticatedMiddleware($name)` removes it):

- It comes after the logged-in requirements unless placed `before: 'authenticated-requirements'`.
- A closure is called with the fortress when the routes are registered, returning `null` to add none, so a plugin adds one only while an option of its own is on.
- It is not for a requirement, which `authenticatedRequirement()` keeps from looping, and the exempt pages don't get those after the requirements.

`getAuthenticatedMiddleware()` gives them all, in order, for a route of a plugin, or `getAuthenticatedMiddleware(allowing: ['email-verification'])` for a page a user may still reach with those requirements unmet, like changing an e-mail that cannot be verified; `getAuthenticatedMiddlewareBeforeRequirements()` gives those before the requirements, for a route that checks none, like the link of an e-mail.

`sessionCheck($name, fn (Model $user, Fortress $fortress) => bool, when: ...)`, a closure or an invokable class, runs on each request through Guardian's `AuthenticateSession` middleware: a session it returns `false` for is logged out.

- `logoutWarning($name, fn (Fortress $fortress) => ?string)` is told by `guardian:logout` after logging users out, like why the open sessions may last; a fortress without any session check warns they last until they expire.
- `withoutSessionCheck($name)` removes one, and `getSessionChecks()` gives those that apply now, by name.
- A check comparing a value kept in the session, like the two-factor plugin's, keeps it on logging in by listening to [`LoggedIn`](#data), under a key of `$fortress->sessionKey(...)`; after the value changes, `$fortress->revokeOtherAccess($user)` ends the "remember me" of the other browsers, which would log in again, and dispatches [`RevokingAccess`](#data) without `everywhere`, so the plugins end the rest (see [revoking the access of the other browsers](users.md#revoking-the-access-of-the-other-browsers)).

### Passwords

`newPasswordRules($name, fn (Fortress $fortress) => [...])` adds rules to a password the user chooses, after Laravel's `Password::default()`: a form of a plugin validates it with `Datalogix\Guardian\Support\Security\NewPasswordRules::forForm()`. On a change or a reset, the rules of the other fortresses of the user are checked too before it is saved, as the password is the same in every one; registering checks those of its fortress only. With `hashing.driver` set to `bcrypt`, `forForm()` refuses a password longer than 72 bytes, as bcrypt ignores what follows.

`savingPassword($name, fn (Model $user, string $password, string $reason, Fortress $fortress) => [...])` runs before a new password is saved, in its transaction, with the user still holding the previous one:

- `$reason` is `reset`, `change` (from `SavesNewPassword`, below), or the one a plugin gives it, like `expired`.
- An exception refuses the password, and the columns it returns are saved with it, but never the password column: the password saved is the one the user chose.
- The password is the same in every fortress of the user, so the hooks of each fortress whose users model it is, and which `canAccess()` it, run too, after those of the current one.
- Registering doesn't run them, as the user isn't saved yet: a plugin keeping the first password, like a history, listens to Laravel's `Registered` event.

`passwordVerified($name, fn (Model $user, string $password, Fortress $fortress) => ...)` runs once the password typed on logging in was right, for a user the fortress lets in, before the authentication steps.

A plugin that confirms the password its own way calls `Guardian::markPasswordConfirmed(method: 'passkey')`: right after it, in a fortress without a password reset, the password update of the account plugin doesn't ask for the current one, as a user who registered that way never knew it (with a password reset, that user chooses one with "Forgot your password?").

A plugin that changes the password itself validates it with `NewPasswordRules::forForm()` and saves it with `saveNewPassword($user, $password)` of `Actions\Concerns\SavesNewPassword`. Like a password reset, it logs the other sessions out, records a [security event](users.md#security-events) and dispatches `PasswordChanged`, but keeps this browser logged in. It refuses the current password with `PasswordChangeException::samePassword()`, and takes `reason:` for the `savingPassword()` hooks.

For a plugin doing the rest itself, the steps of `saveNewPassword()` are there one by one:

- `storePassword($user, $password, $attributes, $reason)` only saves it, with the hooks of the plugins and a new remember token, which ends the "remember me" of every browser, this one included (`Support\Session\RememberedBrowser::keep($user)` gives it back). Neither `$attributes` nor a hook replaces the password column. Call it inside `Guardian::wrapInDatabaseTransaction()`, as the plugins may refuse the password once its hooks ran.
- `validateNewPassword($user, $password, $fortress)` checks the rules of the user's other fortresses (the current fortress by default). Call it before the transaction, so no rule (like a lookup of leaked passwords) keeps one open, and pass the fortresses it returns as `storePassword(..., fortresses: $fortresses)`; without them, `storePassword()` checks the rules itself.
- Once it is saved, `completePasswordChange($user, $type, $fortress)` dispatches `RevokingAccess` and `PasswordChanged` and records the account event `$type`.

### Data

`migration($path, when: fn (Fortress $fortress) => ...)` loads a migration while a fortress uses it, so an application only gets the tables of the features it uses. Rolling back finds only those of the fortresses that have the plugin: a plugin that wants its migrations rolled back once it is removed loads them itself while `migrate:rollback`, `migrate:reset` or `migrate:status` runs. They are published under the `guardian-migrations` tag, so one `vendor:publish --tag=guardian-migrations` brings those of every plugin: `registerPluginFiles()` of `RegistersPluginFiles` does both for `database/migrations`.

`createsUsersWhen($name, $when)` tells that the fortress creates accounts while `$when` is true, so, while Laravel's listener e-mails them, a `MustVerifyEmail` model then needs the verify page of `emailVerification()` (see [what is checked on booting](lifecycle.md)). `sendsEmailsWhen($name, $when)` tells that it e-mails users, so logging in with another identifier than the e-mail then needs an `email` column. Both are checked when the fortresses are validated.

`loginMethod($name, fn (Model $user, Fortress $fortress) => bool)` tells that a user can log in a way of the plugin, like by a link e-mailed or a linked provider. `loginMethodsFor($user)` lists the names of the ways a user can log in, and `canLoginWithout($user, ...$names)` whether one is left without those named: check it before removing a way, so that no account is left nobody can enter. The core counts the `password` when the fortress has a password reset, or the logged-in user just confirmed with it (`passwordConfirmationMethod()` is `password`), as a user made by a plugin never knew it. `withoutLoginMethod($name)` removes one.

`prunable($name, PlansPrunable::class, when: ...)` adds to [`guardian:prune`](fortresses.md#commands). It implements `Datalogix\Guardian\Contracts\Prunable`: `prune($fortresses, $days)` gets every fortress registered and the days given with `--days=name=N`, and returns how many it deleted; `describeCount($count)` is its part of the output, like `3 plans` in "Pruned 3 plans and 2 devices.".

- One that throws is reported and the others still run, but the command then fails.
- It runs only while `when` (given the fortress) is true for some fortress, and the command is scheduled daily while one does.
- The command runs one per name: the fortresses using it must give it the same class, configured the same way, so a configuration of each fortress is read in `prune()` from the fortresses it gets.
- `withoutPrunable($name)` removes one, like one a plugin added that the application prunes itself.

Guardian dispatches events where a plugin keeps something about a user:

| Event                  |                                                                                                                                                                                                                                                                                                                                                |
| ---------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `RevokingAccess`       | The access of a user ends, after a new password (changed or reset), `revokeOtherAccess()` or logging out everywhere: end what gives access, with `everywhere`, and tell the sessions ended with `addLoggedOutSessions($count)`                                                                                                                 |
| `LoggingOut`           | This browser logs out, before the user is (`null` for a user that isn't an Eloquent model; with nobody logged in to the fortress, nothing logs out): end what you keep about this browser. Dispatched again, after its `LoggedOut` account event, for the user of each other guard the session logs out, with the first fortress of that guard |
| `ForgettingUserData`   | A user is deleted, or [`Guardian::forgetUser()`](users.md#deleted-users) was called: forget what you keep about it, or only its secrets with `secretsOnly`; `authenticatableId` and `authenticatableType` (its morph class) find its rows                                                                                                      |
| `PasswordChanged`      | A new password was saved, changed or reset (on a reset, after Laravel's `PasswordReset`), with `fortress` and `user`                                                                                                                                                                                                                           |
| `AccountEventRecorded` | Something happened to an account, recorded with `recordAccountEvent()`: keep it                                                                                                                                                                                                                                                                |
| `LoggedIn`             | A user was logged in by Guardian, in any fortress, with the `user` and the `login` (a `Support\Flow\LoginAttempt`): not on every `Auth::login()`, like the application impersonating the user. Don't keep `login->context`, what the steps passed along                                                                                        |

They are dispatched synchronously, and all but `ForgettingUserData` carry the fortress, which can't be serialized: a listener implementing `ShouldQueue` fails. `ForgettingUserData` would be serialized with the model, its password hash and secrets included, after it is gone: don't queue its listener either. For work in a queue, the listener dispatches a job of its own with the ids it needs. None is dispatched inside a transaction of Guardian (`ForgettingUserData` waits for the commit), and a listener that throws reaches the caller with what came before already done: the new password stays saved, the user stays logged in on `LoggedIn` (the `afterLogin()` callbacks then don't run), and the browser still logs out on `LoggingOut`.

### Account events

Account events are enums backed by strings implementing `Datalogix\Guardian\Contracts\AccountEventType`, or `SecurityEventType` when some of their cases are [security events](users.md#security-events). Their values must be unique across Guardian and the plugins. Register them once, in the `register()` of the service provider:

```php
Guardian::registerAccountEvents(PlanAccountEvent::class);
```

`Guardian::registerAccountEvents()`, `registerLoginMethod()` and `registerIdentifiers()` keep what they are given until the registry is first made, so they don't make it on every boot, and a fortress registered before the provider boots already finds an identifier. A wrong enum throws an `EnumRegistrationConfigurationException` then, or at once after the application booted.

The traits `Datalogix\Guardian\Enums\Concerns\HasAccountEventDefaults` and `HasSecurityEventDefaults` answer the methods a plugin rarely changes, and those the contracts gain later: not a failure, kept by default, told by default only when `isSecurityEvent()`, `describe()` is the `label()`, not caused by the application, not recoverable by a password reset, no action. The enum gives `describe()` (and, for a `SecurityEventType`, `isSecurityEvent()`, `label()` and `lines()`).

A `SecurityEventType` extends `AccountEventType`, like Guardian's `AccountEvent`. All its methods other than `isSecurityEvent()` only matter for the cases that are security events; the others answer neutrally (a short `label()`, no lines, off by default, no action). `label()` must not fall back on `describe()`, whose default is the label, or a case left out of both recurses forever:

| Method                           |                                                                                                                                                                                                        |
| -------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `isSecurityEvent()`              | Whether the case changes the security of the account                                                                                                                                                   |
| `label()`                        | What happened, in a few words, told to the user (the subject of the e-mail); `describe()` tells it for the history, and falls back on it by default                                                    |
| `lines($details)`                | What happened, told to the user, with the details joined by the `time`, `ip` and `device`; it may run in a queued notification, where there is no fortress                                             |
| `isNotifiedByDefault()`          | Whether it is worth telling by default: usually all but those the application causes, like `LoggedOutEverywhere`, unless the user must know, like an account deleted for being inactive                |
| `isCausedByApplication()`        | Done to the user by the application, not something the user may not have done                                                                                                                          |
| `isRecoverableByPasswordReset()` | Whether resetting the password takes the account back, when the user did not do it                                                                                                                     |
| `action($details, $fortress)`    | A button of its own, like `['label' => ..., 'url' => ...]`: in place of resetting the password, or, when resetting would not help, next to asking to contact you, like a link undoing an e-mail change |

Record one with `$fortress->recordAccountEvent($user, PlanAccountEvent::PlanChanged, $details, mailTo: null, notifyUser: true)`, or `Guardian::recordAccountEvent()` for the current fortress. It dispatches [`AccountEventRecorded`](users.md#account-events), for the plugins and the application to keep it, or to tell the user of a security event:

- `mailTo` is another address than the user's, like the one an event must go to when the user no longer has it.
- `notifyUser: false` records one only to be kept: whoever notifies the user skips it.
- Record each happening once: a security event is an account event like any other.
- A plugin sending one whose `isRecoverableByPasswordReset()` is false asks the user to contact you instead of resetting the password, with the button of its `action()` when it gives one.
- A type that isn't registered is recorded all the same, but whatever reads the events back by value, like the activity plugin, shows its raw value.

A plugin that tells the users of the events, like by e-mail, says which ones in `setUp()`, so others can count on it:

```php
$fortress->notifiesUsersWhen('sms', fn (AccountEventType $event, Fortress $fortress) => $this->isEnabled() && $this->sends($event));
```

`notifiesUsersOf($event)` (an `AccountEventType`, or its value, which throws a `ValueError` when no enum registered has it) tells whether any of them tells the users of the event. A plugin whose feature is safe only when the user is told of it checks it in `validate()`, which runs once every fortress and plugin is registered, so the order the plugins are added in does not matter:

```php
public function validate(Fortress $fortress): void
{
    if ($this->getPlansFeature()->isEnabled() && ! $fortress->notifiesUsersOf(PlanAccountEvent::PlanChanged)) {
        throw PlansConfigurationException::planChangeNotTold($fortress->getId());
    }
}
```

A notifier of the same name replaces it, and `withoutUserNotification($name)` removes one.

### Identifiers

What users log in with is an enum backed by strings implementing `Datalogix\Guardian\Contracts\IdentifierType`, like Guardian's `Identifier`: its value is the column of the users table, and what `identifierType('registration')` finds it by once registered (an `IdentifierConfigurationException` before, listing the values registered). A case given to `identifierType()` needs no registration:

```php
Guardian::registerIdentifiers(RegistrationIdentifier::class);
```

| Method                        |                                                                                                                                                                                                                                                                                                      |
| ----------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `label()`                     | What the forms call it, translated                                                                                                                                                                                                                                                                   |
| `normalize($value)`           | As it is kept and looked for, like without the dots of a document number; anything but a string is left as it is                                                                                                                                                                                     |
| `rules()`                     | The validation of the `identifier` field, `required` included. It runs on the value as typed, before `normalize()`: one the mask of `field()` makes, like `123.456.789-09`, must pass                                                                                                                |
| `canBeGenerated()`            | Whether a unique value can be made up, like a username for one registering with a social account: otherwise the user is asked for it                                                                                                                                                                 |
| `field()`                     | How the pages show the field, translated: `type` (`email` or `text`), `inputmode`, `autocomplete`, `placeholder` and `mask`, a template of Alpine's `x-mask` that the tallkit views and the Inertia pages follow (`9` a digit, `a` a letter, `*` either, anything else as is, like `999.999.999-99`) |
| `forgotPasswordDescription()` | What the forgot-password page asks for, translated (the `description` prop of the Inertia page)                                                                                                                                                                                                      |

The Inertia pages get it as the `identifierField` prop, with its `key` and without what is `null`; the value typed is the `identifier` field, and its errors name it by its `label()`.

### Helpers

What the plugins of Guardian use, open to any plugin:

| Class                                                             |                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                 |
| ----------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `Guardian::getCurrentOrDefaultFortress()`                         | The fortress of the request, or the default one: what `AbstractPlugin::get()` reads                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| `$result->toResponse(Guardian::getLoginFeature()->getResponse())` | The response to a `PostAuthenticationFlowResult` of `PostAuthenticationFlow::handle()` or `complete()`: the given one (a class or an instance) once logged in, or the page of the step it stopped at, in the fortress the flow ran for (`isAuthenticated()`, `isPending('two-factor-challenge')`)                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               |
| `Support\Routing\Redirector`                                      | `redirect($url, intended: ..., navigate: ...)` (home without a URL; `navigate: false` loads the whole page), `redirectIntended()` and `redirectToLogin()` (home when the fortress has no login URL), the way the front-end of the fortress redirects, from a Livewire page or an Inertia controller alike                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                       |
| `Support\Status`                                                  | `flash($message, $type, $replace)`: a message shown by the front-end of the fortress, its text a translation key; `$type` is `null` or `success`, `warning`, or `danger` (also `error`)                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         |
| `Support\Registries\EventTypes`                                   | The [account event](#account-events) types by value, a singleton: `accountEvents()`, `getAccountEvent($value)` (`null` when unknown), `accountEventFrom($value)` (throws when unknown), and how each login method is told, `describeLogin($method, $details)` and `describeFailedLogin($method, $details)` (the core registers `password` and `register`, as a plugin does with `Guardian::registerLoginMethod()`)                                                                                                                                                                                                                                                                                                                                                                                                              |
| `Support\Database\UserAttributes`                                 | Columns a users table may not have, even with `Model::shouldBeStrict()`: `has()`, `get()`, `isTaken($modelClass, $column, $value)` (soft-deleted users too), `canReceiveMail($user)`, `passwordColumn($user)` and `keyOf($user)` (what tells the user apart in a key kept elsewhere, like a rate limit: its auth identifier, or else its primary key)                                                                                                                                                                                                                                                                                                                                                                                                                                                                           |
| `Support\Database\AuthenticatableType`                            | What a table of a plugin keeps as the type of a user: `of($user)` (its morph alias, or its class), `candidates($user)` to find rows kept before an alias, and `modelClass($type)`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               |
| `Support\Database\GuardianTables`                                 | `isAlreadyCreated($schema, $table, $columns)` in a migration: skips a table that is already there, and throws when one has the name but not the columns (compared whatever their case)                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                          |
| `Support\Database\UserTables`                                     | `of(__FILE__)` in a migration adding user columns (`migration()` keeps the real path, so `__DIR__.'/../...'` names the same file): the connection, table, source and model (`null` for a table named in the config) of each users table it changes, from `guardian.tables.users`, or else the models of the fortresses using the migration, or else `users`; `ensureExist($tables)` throws a `TableConfigurationException` naming the first missing one before any table is changed (a pretended migration skips the check)                                                                                                                                                                                                                                                                                                     |
| `Support\Database\GuardianColumns`                                | `mark($column)` in a migration adding columns to a table of the application, and `marked($schema, $table, $columns)` on rolling back, so only those are dropped. Laravel writes no column comments on SQLite and SQL Server: there it gives none, and the columns stay after rolling back rather than risk dropping one the application had                                                                                                                                                                                                                                                                                                                                                                                                                                                                                     |
| `Support\Database\HasTable`                                       | For a service with a table of its own, bound `scoped`, which gives its name in `table()`: `query()`, `isAvailable()` and `connectionName()` (`guardian.database_connection`). With `ForgetsUsers`, which needs those two and the `authenticatable_type` and `authenticatable_id` columns, `forget($user)` deletes the rows of a user and returns how many, for `ForgettingUserData`                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| `Support\Session\SessionState`                                    | State of a page across requests, as an array in the session: `start($key, $state)` (`put()` with `started_at`), `put()`, `get()`, `getUnexpired($key, $timeoutSeconds)` (expired after `$timeoutSeconds` seconds from its `started_at`; `false`, `null` or 0 for no limit, and without `started_at` it is expired; an expired one is forgotten) and `forget()`                                                                                                                                                                                                                                                                                                                                                                                                                                                                  |
| `Support\Security\KeyedHash`                                      | An HMAC with a key derived from the application key (HKDF, `guardian-keyed-hash`, so it is never a signature of Laravel; it throws without `APP_KEY`), for a token, code or owner kept instead of the value: `make($value)`, `makeAll($value)` (with the current key and each previous one, to look a hash up) and `check($value, $hash)`, which accepts those made with `app.previous_keys` too, so rotating the key does not break the links sent before                                                                                                                                                                                                                                                                                                                                                                      |
| The fortress                                                      | `storeSessionPasswordHash($user)`, on the guard of the fortress, for a plugin logging a user in without `PostAuthenticationFlow` or changing the password, so only the other sessions are logged out, and `revokeOtherAccess($user)` (see [session checks](#logging-in))                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        |
| `Support\Session\RememberedBrowser`                               | `keep($user, $fortress)` after changing the remember token, so this browser stays remembered (the current or default fortress without one; nothing for a user not logged in on this browser)                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    |
| `Support\Requests\RequestOrigin`                                  | `ip()` and `userAgent()` of the action, `null` on the console and in queues; `clean($value, $maxLength)` makes what the client sent valid UTF-8, cut to `$maxLength` characters                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                 |
| `Support\Requests\IpLocation`                                     | `current()`, where the request comes from, once the application calls `IpLocation::useCloudflare()` (only behind Cloudflare: anyone can send its headers) or `IpLocation::using(fn (string $ip, Request $request) => ...)`; `null` on the console, in queues, or when the resolver fails                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        |
| `Support\Requests\DeviceName`                                     | `fromUserAgent($userAgent)`, like "Chrome on Windows", and `storableFromUserAgent($userAgent)`, untranslated, for one that is stored                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            |
| `Support\HumanTime`                                               | `app(HumanTime::class)->describe($time)`, `['ago' => ..., 'at' => ...]` for the pages (`null` for a blank time); `timezoneUsing(fn () => ...)` shows it in the time zone of the reader (`null` or an invalid one keeps the application's). It is scoped, made again for each request: set the time zone of every request in a service provider with `$this->callAfterResolving(HumanTime::class, fn (HumanTime $time) => $time->timezoneUsing(...))`                                                                                                                                                                                                                                                                                                                                                                            |
| `Actions\Concerns\HasRateLimiter`                                 | For an action: `throttleAction($callback, $onLockout, $key, $maxAttempts, $includeIp = true, $clearOnSuccess = false, $decaySeconds = null)` returns what the callback returns, `true` when it returns nothing, with or without a limit (when locked out, what `$onLockout` returns, if it doesn't throw) (`includeIp: false` counts per key from every IP, `clearOnSuccess` clears the count once the callback returns, `decaySeconds` is the window, a minute by default), or `reserveAttempt()` and `clearAttempts()`, keyed per fortress and IP by `throttleKey()`, on `guardian.cache_store`; `userKey($user)` is the key of a limit per user; `throttlePerIdentifierAndIp($callback, $onLockout, $identifier, $maxAttempts)` limits per identifier and IP, and per IP alone at `ipMaxAttempts($maxAttempts)`, 10 times it |
| `Exceptions\Concerns\HasRateLimitedMessage`                       | `withRateLimitedMessage($field, $seconds, $line)` for the `ValidationException` of a limit; `$line` is a `trans_choice` line with `:seconds` (and `:minutes`), like `…in :seconds second.\|…in :seconds seconds.`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               |
| `Actions\Concerns\CreatesAuthenticatableUser`                     | `createAuthenticatableUser($modelClass, $attributes, $cannotAccessException, $uniqueViolationException, $massAssignmentException, $guardianAttributes, $saved)` creates a user the way registration does, in a transaction: the three closures return the exception of a user the fortress keeps out, an identifier taken and an attribute the model doesn't let fill, `$guardianAttributes` are force-filled, and `$saved` runs in the transaction; `fireUserRegistered($user)` then dispatches `Registered` and, unless Laravel's own listener does it, sends the verification e-mail                                                                                                                                                                                                                                         |
| `Actions\Concerns\MarksEmailVerified`                             | `hasModelColumn($modelClass, $column)`, `hasEmailVerifiedColumn($modelClass)` and `markEmailVerified($user)`, which dispatches `Verified`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                       |
| `Actions\Concerns\RemapsIdentifierField`                          | `remapIdentifierField($data, $fortress)` normalizes the `identifier` field (and `email`, when given) and puts it under the column of the identifier of `$fortress`, the current one by default; `validationAttributes()` names it by its `label()` in the errors                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                |
| `Actions\Concerns\UsesTimebox`                                    | `timeboxed($callback)` runs it in Laravel's `Timebox` for `auth.timebox_duration`, so the time does not tell what happened; call `returnEarly()` on the timebox it gets only on success                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         |
| `Commands\Concerns\FindsUsers`                                    | For a command taking users by their identifier, or by key with `--id` (the command defines `--id`, and `--fortress=` for `resolveFortressWithUsers()`): `resolveFortressWithUsers()` gives the fortress of `--fortress` (the default one without it), or `null` after telling the error for an unknown id or a fortress without a user model; `findUsers($fortress, $values)` returns the users, those the fortress keeps out included (`$fortress->canAccess($user)` tells them apart), and the values no user was found for, and `warnMissing($missing)` tells those                                                                                                                                                                                                                                                          |
| `Http\Middleware\RedirectIfAuthenticated`                         | For a page of guests: a logged-in user goes home, one the fortress keeps out stays a guest                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                      |
| `Http\Responses\LoginResponse`                                    | Extended by a response of its own after logging in, it has `redirectAfterLogin()`: the page of the first unmet [logged-in requirement](#logging-in), or else the intended page, as `LoginResponse` and `RegisterResponse` (which extends it) do                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                 |

The fortress also gives what a plugin reads of it:

- **Identity and users**: `getId()`, `isDefault()`, `getGuard()`, `getUserProvider()`, `getUserModelClass()` (`findUserProvider()` and `findUserModelClass()` give `null` in place of throwing, for a guard without a provider or a provider without a model), `getIdentifierType()`, `hasUser($user)` (the user is of its model and let in), `isCurrentUser($user)` (the user is the one logged in to its guard, compared by type too), `logsUsersIn()` (users can log in to it: with a password, by registering or through a `fallbackLoginUrl()`), `hasVerifiedEmail($user)` (true for a user whose model has no `MustVerifyEmail`: there is nothing to verify), `createsUsers()`, `sendsEmails()` and `notifiesUsersOf($event)`.
- **URLs and routes**: `sessionKey($suffix)` (a key of the session under the fortress, like `guardian.admin.login`), `getUrl()`, `getPath()`, `getDomains()`, `getHomeUrl()`, `getLoginOrHomeUrl()` (the login page, or else home), `generateRouteName($name)`, `route($name)` and `signedRoute($name, $parameters, $expiration)`, the signed link to e-mail, on `app.url` for a fortress without `domain()`; the plain links of an e-mail are built on the same root with `emailRoute($name, $parameters)`, `getEmailUrl()` (the login page, or else the path of the fortress) and a feature's `getEmailUrl($parameters)`, never with `getUrl()` (see [links in e-mails](fortresses.md#links-in-e-mails)).
- **Features and plugins**: the feature of each page, `getLoginFeature()`, `getLogoutFeature()`, `getRegisterFeature()`, `getForgotPasswordFeature()`, `getResetPasswordFeature()`, `getConfirmPasswordFeature()`, `getEmailVerificationPromptFeature()` and `getVerifyEmailFeature()` (`isEnabled()` tells whether it is on; `getFeature($class)` for that of a plugin), `getFeatures()`, `findFeatureByPage($page)`, `getPlugins()` and `getAuthenticationSteps()`.
- **Logged-in requirements**: `isRequirementExemptRoute($route)` and `isRequirementExemptUrl($url)` (the pages the logged-in requirements let through, like the password confirmation, for a middleware of a plugin that does the same), and `findUnmetAuthenticatedRequirement($user)`, the `name` and `url` of the first requirement the user hasn't met, for a custom response.

What a fluent method sets is read back with a getter of the same name, like `getMiddleware()`, `getPersistentMiddleware()`, `getPageProps($page)`, `getLayoutForPage($page)`, `getFramework()`, `getFrameworkOption('folder')`, `getAuthenticatedRequirements()`, `getRoutes()`, `getAuthenticatedRoutes()`, `getPrunables()` (those the fortress uses now) or `getRegistrationFields()`, and the hooks and limits of logging in together with `getLoginSettings()`. Some give what the core makes of it:

- `getLoginContext()` and `getLoginDetails()` are the `loginContext()` and `loginDetails()` callbacks, by name.
- `getLogoutWarnings()` is the text of each `logoutWarning()`, leaving out those that return none.
- `getNewPasswordRules()` is the rules of every `newPasswordRules()` together, and `collectSavingPasswordAttributes($user, $password, $reason)` runs the `savingPassword()` hooks and gives the columns to save with the password (`storePassword()` calls it for every fortress of the user).
- `getRegistrationFieldRules()` is the rules of each `registrationField()`, by field.
- `getLivewireSlots($place)` is the Livewire slots of a place, as `<x-guardian::slot>` renders them.
- `getMigrations()` is each `migration()`, by path, and whether the fortress uses it; `Fortress::migrationPath($path)` is the real path, so `__DIR__.'/../...'` and the `__FILE__` of the migration name the same one.
- `hasLayouts()` tells whether a layout is set, and `getPasswordConfirmationMiddlewareName()` is the name of the middleware guarding the routes behind the password confirmation.

`getFrameworkAdapter()` is the adapter of its front-end, and `isAuthenticatedPage($page)` tells whether a page is listed for a logged-in user. In a Blade view, `guardian()` is the `Guardian` facade's manager.

### Anything else

The actions and responses of Guardian are resolved through the container: bind a subclass to change one. `Fortress` and the `Guardian` facade are macroable.
