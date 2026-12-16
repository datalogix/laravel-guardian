# Front-ends

**Livewire** is the default (`guardian.framework`, or `GUARDIAN_FRAMEWORK=inertia`); a value that is neither throws a `FrameworkConfigurationException`. These are the only front-ends: a plugin brings pages for both, and an application wanting another one gives each feature a [route action](pages.md) of its own. To change the pages of a fortress, point it to a folder of views; pages missing from it keep the bundled ones:

```php
Fortress::make()->livewire(views: 'admin.auth')->admin();
```

The bundled views and layouts come in two sets: built with [`datalogix/tallkit`](https://github.com/datalogix/tallkit) when it is installed, and in plain Blade otherwise. `LivewireAdapter::useTallkit(false)` in the `register()` of a provider keeps the plain Blade set with tallkit installed (`true` only with tallkit installed, to undo a `false`, like in tests; `null` detects it again). Publish them (`--tag=guardian-views`) to write your own.

The plain Blade ones (`resources/views/blade`) have the markup and the Tailwind classes of the Inertia pages, so they need your Tailwind build, or to be published and styled your way:

1. Add the folder of the views to the sources of Tailwind, in your CSS: `@source "../../vendor/datalogix/laravel-guardian*/**/*.blade.php";`.
2. Publish the config (`--tag=guardian-config`) and give your entry point to `guardian.livewire.assets`, like `['resources/css/app.css']`: their layouts load it with `@vite`.
3. Build your assets (`npm install && npm run build`, or keep `npm run dev` running): until then the pages show unstyled.

The mask of an identifier (like a CPF's) is applied with the `x-mask` of Alpine, which Livewire brings.

**Inertia** ships default pages for Vue and React, for an application where Inertia is already set up (root view and client entry). Choose it (`GUARDIAN_FRAMEWORK=inertia`, or `->inertia()` on a fortress), add your `HandleInertiaRequests` middleware and publish the pages:

```php
Fortress::make()->inertia()->product()->default()->middleware([HandleInertiaRequests::class]);
```

```bash
php artisan vendor:publish --tag=guardian-inertia-vue    # or guardian-inertia-react
```

They are published to `resources/js/pages/Guardian` (the versions they need are in [Installation](installation.md)).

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

## Page keys

`layoutForPage()` and `inertia(pages: [...])` take the key of a page:

| Feature                     | Keys                                |
| --------------------------- | ----------------------------------- |
| `login()`, `registration()` | `login`, `register`                 |
| `passwordReset()`           | `forgot-password`, `reset-password` |
| `passwordConfirmation()`    | `confirm-password`                  |
| `emailVerification()`       | `email-verification-prompt`         |
