# Plugins

What only some applications need comes in packages of its own, added to the fortresses that use it.

## Using a plugin

Install it with Composer, then add it to a fortress. Its options are the named arguments of `make()`:

```php
use Acme\Plans\PlansPlugin;

Fortress::make()->product()->default()->plugin(PlansPlugin::make(trial: true));
```

`plugins([...])` adds several. Each fortress gets an instance of its own: make one per fortress. Then `PlansPlugin::get()` is the plugin of the current fortress (of the default one outside its routes), and `$fortress->getPlugin(PlansPlugin::class)` the one of a given fortress. `$fortress->hasPlugin(PlansPlugin::class)` tells whether it has it. A subclass counts as the plugin, so an application may extend one.

The presets of Guardian configure only Guardian: a plugin is added explicitly, with its own options. `php artisan about` lists the plugins of each fortress.

## Writing a plugin

A plugin implements `Datalogix\Guardian\Contracts\Plugin`. `AbstractPlugin`, from `datalogix/laravel-guardian-plugin-kit`, gives `make()`, `get()` and empty hooks:

```php
use Datalogix\GuardianPluginKit\AbstractPlugin;
use Datalogix\Guardian\Fortress;

class PlansPlugin extends AbstractPlugin
{
    protected Fortress $fortress;

    public function __construct(protected bool $trial = false) {}

    public function getId(): string
    {
        return 'plans';
    }

    public function register(Fortress $fortress): void
    {
        $this->fortress = $fortress;

        $fortress
            ->feature(PlansFeature::class)
            ->signedInPage('plans', 'Plans', order: 35)
            ->migration(__DIR__.'/../database/migrations/2026_01_01_000000_create_plans_table.php');
    }
}
```

- `getId()` is unique within a fortress: adding two plugins with the same ID throws a `PluginException`.
- `register($fortress)` runs when the plugin is added, so what comes next in the chain can use or move what it added, like `->authenticationStep('terms', ..., after: 'plan-choice')` after a step the plugin added. The ID of the fortress may not be set yet.
- `boot($fortress)` runs whenever the fortress boots, on each request it serves, before the callbacks of `bootUsing()`.
- `validate($fortress)` runs once every fortress is registered: throw on a configuration that cannot work.

`make()` resolves the plugin through the container, so its constructor may also ask for services. What is not about one fortress, like bindings, listeners or publishing files, goes in the service provider of the package.

### What plugins share

`datalogix/laravel-guardian-plugin-kit` holds what plugins share and Guardian itself doesn't need: `AbstractPlugin`, the `CollectingUserData` event they add the data of a user to, the `PasswordConfirmationConfigurationException` of a page that needs `passwordConfirmation()`, the base middleware of the page of an authentication step (`EnsurePendingAuthStepAccess`), helpers for their tables and sessions, and a base to test a plugin, `Datalogix\GuardianPluginKit\Testing\TestCase`:

```php
use Datalogix\GuardianPluginKit\Testing\TestCase as GuardianTestCase;

abstract class TestCase extends GuardianTestCase
{
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), PlansServiceProvider::class];
    }

    protected function packageMigrationPaths(): array
    {
        return [dirname(__DIR__).'/database/migrations/2026_01_01_000000_create_plans_table.php'];
    }
}
```

## What a plugin can add

Everything below is also open to the application itself, on its fortresses.

### Features and pages

A feature is a page or a set of routes of the fortress, a subclass of `Datalogix\Guardian\Features\Feature`. `feature()` adds one, made through the container with the fortress, and `getFeature(PlansFeature::class)` returns it. `replaceFeature(LoginFeature::class, AcmeLoginFeature::class)` replaces one of Guardian for this fortress only, before a preset configures it; binding the class in the container replaces it for all of them.

The pages of a feature are shown by the front-end of the fortress. Register their Livewire component and Inertia controller by their key, in the service provider or in `register()`:

```php
use Datalogix\Guardian\Enums\Framework;

Guardian::registerPages(Framework::Livewire, ['plans' => Plans::class]);
Guardian::registerPages(Framework::Inertia, ['plans' => PlansController::class]);
```

A page registered for a key Guardian has wins over the bundled one. The Inertia pages translate their texts with `t()`: register the lines they use, a JSON list or its path, so they reach the page translated:

```php
Guardian::registerPageLines(__DIR__.'/../resources/lines.json');
```

An Inertia page is the component of its key in studly case, under the prefix of the fortress: `Guardian/PlanChoice` for `plan-choice`. `InertiaAdapter::nameComponents(['sso-choice' => 'SSOChoice'])` gives another name.

`pageProps($page, fn (Fortress $fortress, string $page) => [...])` adds data to a page: the variables of its Livewire view and layout, or the props of its Inertia page. It is called on each render, and wins over the data of the page itself. `*` adds to every page, before the props of each one.

`slot($name, livewire: ..., inertia: ...)` adds to a place of the pages: `{page}.top` is above the title, `{page}.before` and `{page}.after` above and below the content of each page, like `login.after` under the form of signing in. `*` is every page, like `*.top`. With Livewire, a view or a closure returning HTML, given the page; with Inertia, the name of a component published to the `slots` folder next to the pages, which reads the props of the page.

`signedInPage($page, $label, order: 100, danger: false)` lists a page in the [menu of a signed-in user](users.md#pages-of-a-signed-in-user), and `withoutSignedInPage($page)` removes one. A feature whose `usesSignedInLayout()` returns `true` gets the [signed-in layout](fortresses.md#layouts).

### Signing in

Between proving who the user is and signing them in, the fortress runs its authentication steps, in order. A step implements `Datalogix\Guardian\Contracts\AuthenticationStep`: `isRequired($signIn)` says whether this sign-in needs it, `start($signIn)` keeps in the session what its page needs, and `response()` sends the user there. The first step required stops signing in. Once its page is done, it calls `PostAuthenticationFlow::finalize()` to go on.

```php
->authenticationStep('terms', AcceptTermsStep::class, after: 'plan-choice')
->withoutAuthenticationStep('terms')
```

A step of the same name is replaced where it is, unless `before` or `after` moves it. `SignIn` has the user, whether to remember them, the method, a context the plugins fill and the details recorded with it. A plugin signing users in its own way calls `app(PostAuthenticationFlow::class)->handle($user, $remember, 'passkey', $context, $details)`, and tells the [account events](users.md#account-events) how it went with `Guardian::registerSignInMethod('passkey', fn (array $details) => __('Signed in with a passkey'))`. `beforeSignIn(fn (SignIn $signIn) => ...)` runs once every step is passed, before the user is signed in, and an exception there keeps them out. `afterSignIn()` runs once they are signed in. `signInDetails($name, fn (SignIn $signIn) => [...])` adds details to the `LoginSucceeded` [account event](users.md#account-events), right before it is recorded, like whether the sign-in came from a new device: one of the same name takes the place of the first.

`fallbackSignInUrl($name, fn (Fortress $fortress) => ...)` is where users sign in when the fortress has no login page, like a page signing in by a link: guests are sent to the first one that gives a URL.

`signedInRequirement($name, $check, $redirect)` is what a user must do right after signing in or up, before reaching the page they wanted, like verifying the e-mail. `$check` gets the user and the fortress, and the first one unmet calls its `$redirect`. It takes `before` and `after` too. `authenticatedRouteMiddleware([...])` adds middleware to the signed-in pages and the routes of `authenticatedRoutes()`, as names or closures returning one.

`newPasswordRules(fn (Fortress $fortress) => [...])` adds rules to a password the user chooses, after Laravel's `Password::default()`. `savingPassword(fn (Model $user, string $password, string $reason) => [...])` runs before a new password is saved, in its transaction, with the user still holding the previous one: `$reason` is `change`, `reset`, or one of a plugin. An exception refuses the password, and the columns it returns are saved with it. `passwordVerified(fn (Model $user, string $password) => ...)` runs once the password typed on signing in was right, before the authentication steps.

A plugin that confirms the password its own way calls `Guardian::markPasswordConfirmed(via: 'passkey')`: right after it, updating the password doesn't ask for the current one, as a user who signed up that way never knew it.

`sessionFingerprint($name, $fingerprint, when: ...)` keeps something about the user in the session on signing in, as a closure or an invokable class: when it changes, the other sessions of the user are signed out.

`sessionCheck($name, fn (Model $user, Fortress $fortress) => bool, when: ...)` runs on each request through Guardian's `AuthenticateSession` middleware: a session it returns `false` for is signed out. `signOutWarning($name, fn (Fortress $fortress) => ?string)` is told by `guardian:sign-out` after signing users out, like why the open sessions may last; a fortress without any session check warns they last until they expire.

### Data

`migration($path, when: fn (Fortress $fortress) => ...)` loads a migration while a fortress uses it, so an application only gets the tables of the features it uses. Rolling back finds only those of the fortresses that have the plugin: a plugin that wants its migrations rolled back once it is removed loads them itself while `migrate:rollback`, `migrate:reset` or `migrate:status` runs. Publish them with the `guardian-migrations` tag, so publishing those of Guardian brings them too.

`createsUsersWhen($name, $when)` tells that the fortress creates accounts while `$when` is true, so a `MustVerifyEmail` model then needs `emailVerification()`. `sendsEmailsWhen($name, $when)` tells that it e-mails users, so signing in with another login than the e-mail then needs an `email` column. Both are checked when the fortresses are validated. `tellsUsersWhen($name, $when)` tells that the users are told of the security events, like by e-mail: without it, `php artisan about` warns they are only recorded.

`prunable($name, PlansPrunable::class, when: ...)` adds to [`guardian:prune`](fortresses.md#commands). It implements `Datalogix\Guardian\Contracts\Prunable`: `prune($fortresses, $days)` gets every fortress registered and the days given with `--days=name=N`, and returns how many it deleted; `describe($count)` is its part of the output. The command is scheduled daily while a fortress needs one of them. `withoutPrunable($name)` removes one, like one a plugin added that the application prunes itself.

Guardian dispatches events where a plugin keeps something about a user:

| Event | |
| --- | --- |
| `RevokingAccess` | The access of a user ends, after a password change or signing out everywhere: end what gives access, with `everywhere`, and tell the sessions ended with `addSessions($count)` |
| `SigningOut` | The user signs out of this browser, still signed in: end what you keep about this browser |
| `ForgettingUserData` | A user is deleted: forget what you keep about it, or only its secrets with `secretsOnly` |
| `AccountEventRecorded` | Something happened to an account, recorded with `recordAccountEvent()`: keep it |
| `SignedIn` | A user was signed in by Guardian, in any fortress, with the `signIn`: not on any login, like the application impersonating the user |

### Account events

Account events are enums implementing `Datalogix\Guardian\Contracts\AccountEventType`, or `SecurityEventType` when some of their cases are [security events](users.md#security-events), registered once, usually in the service provider. Their values must be unique across Guardian and the plugins:

```php
Guardian::registerAccountEvents(PlanAccountEvent::class);
```

Then `$fortress->recordAccountEvent($user, PlanAccountEvent::Upgraded)`, or `Guardian::recordAccountEvent()` for the current fortress, dispatches `AccountEventRecorded` (with `fortress`, `user`, `event`, `details`, `ipAddress`, `userAgent`, `time` and `mailTo`), for the plugins and the application to keep it, or to tell the user of a security event (`mailTo:` for another address than the user's). Record each happening once: a security event is an account event like any other. One whose `isUndoneByResettingThePassword()` is false asks the user to contact you instead of resetting the password.

### Identifiers

What users sign in with is an enum implementing `Datalogix\Guardian\Contracts\Identifier`, like Guardian's `IdentifierKey`: its value is the column of the users table, and what `identifierKey('registration')` finds it by once registered:

```php
Guardian::registerIdentifiers(RegistrationIdentifier::class);
```

| Method | |
| --- | --- |
| `label()` | What the forms call it, translated |
| `normalize($value)` | As it is kept and looked for, like without the dots of a document number; anything but a string is left as it is |
| `rules($extra)` | The validation of the login field, with `$extra` |
| `unique($modelClass, $column)` | A rule refusing a value another user has: the `ChecksUniqueIdentifier` trait compares the normalized value |
| `canBeGenerated()` | Whether a unique value can be made up, like a username for one signing up with a social account: otherwise the user is asked for it |
| `field()` | How the pages show the field, translated: `label`, `type` (`email` or `text`), `inputmode`, `autocomplete`, `placeholder`, `mask` (a mask of tallkit, for the Livewire pages) and `forgotPasswordDescription` |

The Inertia pages get it as the `identifier` prop, with its `key` and without what is `null`.

### Anything else

The actions and responses of Guardian are resolved through the container: bind a subclass to change one. `Fortress` and the `Guardian` facade are macroable.
