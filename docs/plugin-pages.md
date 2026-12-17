# Pages of a plugin

A page is a [feature](writing-plugins.md#features-and-pages) with a Livewire component and an Inertia controller, registered by its key: the front-end of the fortress picks one. This one asks a logged-in user to choose a plan, under the key `plan-choice`.

## The feature

```php
use Datalogix\Guardian\Features\Feature;

class PlanChoiceFeature extends Feature
{
    protected function defaultRouteSlug(): string
    {
        return 'plans/choose';
    }

    protected function defaultRouteName(): string
    {
        return 'auth.plans.choose';
    }

    protected function defaultResponse(): string
    {
        return PlanChosenResponse::class;
    }

    protected function defaultMaxAttempts(): int|false
    {
        return false;
    }

    protected function page(): string
    {
        return 'plan-choice';
    }

    public function registerRoutes(): void
    {
        $this->registerPageRoute($this->getRouteSlug(), $this->fortress->getAuthenticatedMiddleware());
    }
}
```

- `defaultRouteAction(): string|Closure|array` is, by default, `resolvePageAction(page())`: the page of the front-end of the fortress, read lazily, so a preset may change the front-end after the plugin is added. Override it, with that return type or a narrower one (like `string` for a controller), for a route action of another kind. `getRouteAction()` gives the one in use: the default, the one given to `configure(routeAction: ...)`, `false` once turned off, or `null` before `configure()`.
- `registerPageRoute($path, $middleware)` registers the page, and with Inertia the endpoints of its controller, under the same middleware but for `signed` on the endpoints; with Inertia, neither the page nor its endpoints keep the rate limits, as the actions limit their attempts. A page of a logged-in user takes `getAuthenticatedMiddleware()` (`allowing: ['email-verification']` when an unverified user may reach it, and so for any requirement the page lets in); a page of guests takes `RedirectIfAuthenticated::class`.
- `registerRoute($method, $path, $middleware)` registers the route action under the route name of the feature with another method, for a feature without a page, like `logout()`, which takes any method; the `aliases` of the feature answer `aliasMethods()`, `GET` and `HEAD` by default.
- `throttleMiddleware()` limits the requests to a route by the `maxAttempts` of the feature, per fortress and page, on `guardian.cache_store`, and `throttleMiddleware($maxAttempts, $endpoint)` a route with a limit of its own, like that of a link sent by e-mail (`$endpoint` gives it a counter apart from the page's). It doesn't count the posts of a form, which go to Livewire's update route or to the endpoints of the Inertia controller (Inertia drops it from the page and its endpoints, as a failed post goes back to the page): limit the attempts in the action, with `getMaxAttempts()` and [`HasRateLimiter`](writing-plugins.md#helpers), as Guardian's actions do.
- The response is a `Responsable`, resolved through the container, that the page returns once done, built with `$feature->makeResponse($parameters)` (a closure given as `response` may return the class or an instance): an application replaces it with `getFeature(PlanChoiceFeature::class)->configure(response: ...)`, an option of the plugin, or a binding. Its `toResponse()` may return `null` to stay on the page, on both front-ends, like `EmailVerificationPromptResponse`. A page without a form, which never responds, returns `''` from `defaultResponse()`.
- Routes of its own, like a file the page links to, use `Route::` with `getEndpointName('file')` as their name, so `getEndpointUrl('file')` links to them.

`$fortress->getFeature(PlanChoiceFeature::class)->getUrl()` is the URL of the page, `null` while the feature is off; `getEmailUrl()` is the one to put in an e-mail (see [links in e-mails](fortresses.md#links-in-e-mails)). A plugin usually gives a helper for it, like `getPlanChoiceUrl()`.

## Livewire

The component extends `Datalogix\Guardian\Framework\Livewire\Pages\Page`. Its view is `guardian::{key}`, or the one under the `views` option of the fortress when it has one, in the layout the fortress gives the page:

```php
use Datalogix\Guardian\Framework\Livewire\Pages\Page;
use Datalogix\Guardian\Guardian;

class PlanChoice extends Page
{
    public string $plan = '';

    public function submit()
    {
        $action = app(ChoosePlan::class);

        $action(Guardian::user(), $this->validate($action::rules()));

        return PlansPlugin::get()->getPlanChoiceFeature()->makeResponse(); // helpers of the plugin
    }

    protected function getViewData(): array
    {
        return ['plans' => PlansPlugin::get()->getPlans()];
    }
}
```

- `getViewData()` gives the variables of the view; `pageProps()` of the fortress adds to them. `getTitle()` gives the title of the browser tab, before the name of the application (`__('Choose a plan')`, `null` by default for the name alone). `getLayoutData()` gives those of the layout, by default the page key, the title and the `pageProps()` of the render, which it is given.
- The `{key}.top` slot goes above the title, placed by the view, so it stays with a layout of the application: first in the root element of a tallkit view, and by the `card` of a plain Blade view (`resources/views/blade`). The view places `{key}.before` under its title and `{key}.after` under its content, before the links at the bottom, as the Inertia pages do, in one root element.
- A plugin gives each view twice, in `resources/views/tallkit` (with the `<tk:>` components) and `resources/views/blade` (plain Blade), and what both use in `resources/views/shared`.
    - In the tallkit view, the slots go around a `tk:section`: `<x-guardian::slot place="plan-choice.top" />` before it, `<tk:alert.session />` and `<x-guardian::slot place="plan-choice.before" />` first in it, then its `<tk:form :alert="false" :toast="false">` (the error is told under its field), and `.after` after the section. Give the section `title:level="1"`, so its title is the heading of the page.
    - The plain Blade one is wrapped in `<x-guardian::card page="plan-choice" :title="..." :description="...">` (`wide` for a wider card, like the `wide` of `AuthLayout`), which places the `top`, `before` and `after` slots and the status, with a `footer` slot for the links under it; its form is `<x-guardian::form wire:submit="submit">`, which takes the focus to the first error after a refused submit, in document order, like the Inertia pages.
- Guardian's components are there for both, under the same names: `<x-guardian::identifier :identifier-type="$identifierType" />` (the field users log in with: the Livewire pages keep the identifier of the fortress in `$identifierType` and the value typed in `$identifier`) and `<x-guardian::footer :text :link-label :href />` (the link under a page). Both sets have [`devices`](#the-devices-component) too.
- The plain Blade views (`resources/views/blade`) also have `form`, `field`, `checkbox`, `button`, `link` and `alert`, like the components of the Inertia pages and with their props (`field` binds the property named `model` (its `name` by default) and is `required` by default, `button` is a `type="button"` by default, with `variant` (`primary`, `secondary`, `danger`) and `full`, and `alert` takes a `variant` (`success`, `warning`, `danger`) and `live`), and `<x-guardian::html :title="...">`, the document of their layouts, for a layout of your own; a `wire:model` given to `field` or `checkbox` replaces theirs, like `wire:model.live`.
    - `form` posts with `method="post"`, so a submit before Livewire loads keeps the password out of the URL; `field` and `checkbox` take an `id` of their own (the error follows it) and add an `aria-describedby` given to them to that of their error.
- Every text of a view goes through `__()`, and its translation in the `pt_BR.json` of the plugin: the test of the translations (`ChecksPageTranslations`) checks the lines of the views too.
- `forgettingSecrets(fn () => ..., 'password', 'password_confirmation')` clears the properties given (at least one) after the action, even when it throws, as Livewire sends public properties back to the browser. Mark what the user must not change `#[Locked]`.
- `flashFailure($exception)` shows an error the page has no field for.
- `Redirector` redirects with `wire:navigate`.

### The devices component

`<x-guardian::devices :items="$sessions" revoke="logout" />` lists devices, like those of the [sessions](https://github.com/datalogix/laravel-guardian-sessions/blob/main/docs/sessions.md) and [two-factor](https://github.com/datalogix/laravel-guardian-two-factor/blob/main/docs/two-factor.md) plugins, and renders nothing without any:

| Prop                                   | Description                                                                                   |
| -------------------------------------- | --------------------------------------------------------------------------------------------- |
| `items`                                | The devices, an array each, with the keys below                                               |
| `revoke`                               | The Livewire action of the button of each one, given its `id`. Without it, there is no button |
| `revoke-all`                           | The action for all the others, shown with more than one item                                  |
| `revoke-label`, `revoke-all-label`     | The texts of the buttons                                                                      |
| `revoke-confirm`, `revoke-all-confirm` | The confirmation asked before each                                                            |
| `remembered-label`                     | The badge of a remembered item                                                                |

An item needs an `id`, and may have `name`, `ip_address`, `location`, `last_active_at`, `current` (this browser, which gets no button), `remembered`, `logged_in_at`, `last_ip_address` and `last_location` (shown when the IP address changed). The dates are Carbon instances or strings.

## Inertia

The controller extends `Datalogix\Guardian\Framework\Inertia\Controllers\PageController`. It renders the component of the key under the folder of the fortress (`Guardian/PlanChoice`), with the props every page gets (`status`, `statusType`, `endpoints`, `translations`, `slots` and `guardianPage`), then the `props()` of its controller, then the `pageProps()` of the fortress, which win over the others:

```php
use Datalogix\Guardian\Framework\Inertia\Controllers\PageController;
use Datalogix\Guardian\Guardian;
use Illuminate\Http\Request;

class PlanChoiceController extends PageController
{
    protected static function page(): string
    {
        return 'plan-choice';
    }

    protected function props(Request $request): array
    {
        return ['plans' => PlansPlugin::get()->getPlans()];
    }

    public function submit(Request $request)
    {
        $action = app(ChoosePlan::class);

        $action(Guardian::user(), $request->validate($action::rules()));

        return $this->respond(PlansPlugin::get()->getPlanChoiceFeature()->makeResponse(), $request);
    }
}
```

- `endpoints()` lists the routes the page posts to, as `name => [method, URI suffix, controller method, route constraints]`: by default `submit`, a `post` to the page itself. The page gets the URLs of those without route parameters as `endpoints.{name}`.
- `__invoke()` renders the page: override it to redirect first, like when there is nothing left to choose.
- `respond($response, $request)` turns the response of the feature into one Inertia follows; one that returns nothing stays on the page.
- `identifierField()` gives the `identifierField` prop of a page with the field users log in with; the value typed goes in its `identifier` field.

Side by side:

| Livewire page                                                                                                                                          | Inertia controller                                                                                                       |
| ------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------ |
| `getPageName()`: the page key, read from the feature it is the route action of, else the key it is registered under, else its class name in kebab case | `page()`: the page key, declared                                                                                         |
| `getViewData()`, plus the `pageProps()` of the fortress                                                                                                | `props($request)`, plus the `pageProps()` of the fortress                                                                |
| The view of `LivewireAdapter::viewFor($page, $fortress)`: `guardian::{key}`, or the one under the `views` option                                       | The component of `InertiaAdapter::componentFor($page, $fortress)`: `{folder}/{Key}`, or the one under the `pages` option |
| `getLayout()`: the layout the fortress gives the page                                                                                                  | The layout component the page wraps itself in (`AuthLayout`, `AuthenticatedLayout`)                                      |
| `getTitle()`                                                                                                                                           | The `title` of that layout component                                                                                     |
| The page key reaches the layout as `page` (`getLayoutData()`)                                                                                          | The page key reaches the component as the `guardianPage` prop                                                            |
| `submit()`, called by `wire:submit="submit"`, returns the response                                                                                     | `submit($request)`, the `submit` endpoint, returns `$this->respond($response, $request)`                                 |

Guardian's adapters, `LivewireAdapter` and `InertiaAdapter`, are made through the container: bind a subclass, as a singleton in the `register()` of a service provider, to change how the pages are found or registered, and the pages of every fortress use it. `app(FrameworkResolver::class)->register($adapter)` puts an adapter in place of the one of its front-end; Guardian's pages use it when it extends the bundled one (`FrameworkResolver::adapterOf()`), else the bundled one from the container.

The Vue and React pages translate their texts with `t()`, from the lines the plugin registers (`registerPageLines()`). The registration page gets `asksEmail`, whether it asks for the e-mail apart from the identifier.

They reuse the components of Guardian's pages, from `./components` (`../components` from a slot component):

- `AuthLayout` and `AuthenticatedLayout`: the title, the status and the slots; `wide` for a wider card; `statusType` gives the type of a status of its own; `footer`, a slot in Vue and a prop in React, for the links under the card.
- `Field` (`required` by default), `Checkbox` and `Button`, which pass other attributes to their input or button. `Field` and `Checkbox` take an `id` of their own, their name by default (their label and error follow it), and add a given `aria-describedby` to that of their error. `Button` is disabled while `processing` or when `disabled` (in React it also takes a `className`).
- `IdentifierField`, the `Field` of the identifier: its `field` prop takes the `identifierField` prop of the page, for the label, type, `autocomplete`, `inputmode`, mask and placeholder, and its `name` is `identifier` unless given; `v-model` in Vue, `value` and `onChange` in React, and the other props, like `error`, `id` or `autofocus`, go to the `Field`.
- `Alert` (`live` makes it a live region of its own, by default), `GuardianSlot` and `TextLink` (the link under a page).

Next to them, the modules both stacks share:

- `useTranslator`: `useTranslator()`, whose `t(line, replace)` translates with the lines the page got, replacing `:name`, `:Name` and `:NAME` in one pass, like Laravel. It has no plural forms: write one line for each case.
- `translator`: `makeTranslator(getLines)`, the `t()` of `useTranslator()` over lines read from elsewhere, and its `Translator` type.
- `types`: `IdentifierField` (the `identifierField` prop), `AuthenticatedPage`, `RegisterFormData` and `GuardianPageProps` (the props every page gets, for `usePage<GuardianPageProps>()`).
- `registerForm`: `useRegisterForm()`, the form of the registration page for the components of the `register.fields` slot; a page of its own with that slot gives them its form by wrapping the slot in `RegisterFormProvider` (`:form`, Vue) or `RegisterFormContext` (`value`, React).
- `useFocusOnError`: the `onError` of a form that, once the errors render, focuses its first error, in document order: an invalid field, or a `danger` `Alert` that is a live region (`live`, the default) with `tabindex="-1"` (`tabIndex={-1}` in React) for an error with no field. In Vue, `const focusOnError = useFocusOnError()` with `ref="formElement"` on the form (`useFocusOnError('name')` for a ref of another name); in React, `const [formRef, focusOnError] = useFocusOnError()` with `ref={formRef}`.
- `focus`: `focusFirstError(root)`, what `useFocusOnError` runs: it focuses the first invalid field, or a `danger` `Alert` that is a live region (`live`, the default) with `tabindex="-1"` (`tabIndex={-1}` in React), under `root` (the whole page by default).
- `mask`: `applyMask(value, mask)`, the steps of Alpine's `x-mask`, and `maskInput(input, mask)`, which masks an input and keeps the caret where it was.
- `status`: `alertVariant(type)`, the `Alert` variant of a status type.

## Registering them

In the service provider of the package:

```php
use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Plugins\RegistersPluginFiles;
use Illuminate\Support\ServiceProvider;

class PlansServiceProvider extends ServiceProvider
{
    use RegistersPluginFiles;

    public function register(): void
    {
        $this->registerPluginFiles('guardian-plans', dirname(__DIR__));
    }

    public function boot(): void
    {
        Guardian::registerPages(Framework::Livewire, ['plan-choice' => PlanChoice::class]);
        Guardian::registerPages(Framework::Inertia, ['plan-choice' => PlanChoiceController::class]);
    }
}
```

`registerPluginFiles()` registers what the package has under its root: the config `config/guardian-plans.php` (merged, and published under `guardian-plans-config`), the migrations of `database/migrations` (published under `guardian-migrations`, and loaded while rolling back), the pages of `resources` and its translations, `resources/lang`. For a package laid out another way, the methods it calls are there on their own:

- `publishMigrations($directory)` publishes migrations under `guardian-migrations`;
- `loadMigrationsForAllMigrationsCommands($directory)` loads them while rolling back;
- `registerPageFiles($resources)` and `registerTranslations($directory, $name)`, below;
- `runningCommand($patterns)` tells whether Artisan runs a command matching them, like `['migrate:*']`.

`registerPageFiles(__DIR__.'/../resources')` loads the Livewire views of `resources/views/tallkit` (when tallkit is installed) or `resources/views/blade`, and of `resources/views/shared`, under `guardian::`, registers the lines of `resources/lines.json`, and publishes the views and the Vue and React pages (`resources/js/vue`, `resources/js/react`) under the tags of Guardian, those the package has: one `vendor:publish --tag=guardian-inertia-vue` brings the pages of Guardian and of every plugin. The Inertia pages are copies: the application publishes them again, with `--force`, after updating a plugin that changed them.

`registerTranslations(__DIR__.'/../resources/lang', 'guardian-plans')` loads the JSON translations of the plugin and publishes them under the `guardian-plans-lang` tag, to `lang/vendor/guardian-plans`: a folder of its own, as the files of Guardian and of each plugin have the same names. Once published, they win over the bundled files of every package, and the application's `lang/{locale}.json` over all of them.
