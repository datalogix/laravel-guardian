# Installation

Requires PHP 8.2 or later and Laravel 12.71+ or 13.40+.

```bash
composer require datalogix/laravel-guardian
```

Until a fortress is registered (see [Quick start](#quick-start)), every web request fails with a `FortressRegistryConfigurationException` while developing (`app.debug` on, or an environment other than `production`), `/up` included; in production the application runs without any page of Guardian. Register one before deploying.

Then install the front-end you use.

Livewire front-end (default), Livewire 4 (4.4 or later):

```bash
composer require livewire/livewire
```

Inertia front-end, `inertiajs/inertia-laravel` 2 or 3 (the bundled pages need `@inertiajs/vue3` or `@inertiajs/react` 2 or 3, with Vue 3.5 or React 19):

```bash
composer require inertiajs/inertia-laravel
```

Then choose it (`GUARDIAN_FRAMEWORK=inertia`, or `->inertia()` on a fortress), add your `HandleInertiaRequests` middleware to the fortress and publish the pages (`php artisan vendor:publish --tag=guardian-inertia-vue`, or `guardian-inertia-react`). This assumes Inertia is already set up in the app (root view and client entry). See [Front-ends](fortresses.md#front-ends).

The bundled Livewire views are built with [`datalogix/tallkit`](https://github.com/datalogix/tallkit) when it is installed, and in plain Blade, styled with Tailwind like the Inertia pages, otherwise. Guardian needs tallkit 1.2 or later (`composer require datalogix/tallkit`; with an older one installed, Composer refuses to install Guardian). Publish them (`php artisan vendor:publish --tag=guardian-views`) to write your own.

Without tallkit, the plain Blade views, in the package, need your Tailwind build: add `@source "../../vendor/datalogix/laravel-guardian*/**/*.blade.php";` to your CSS, publish the config (`php artisan vendor:publish --tag=guardian-config`), set `livewire.assets` to its entry point, like `['resources/css/app.css']`, and build your assets (`npm install && npm run build`, or keep `npm run dev` running; until then the pages show unstyled). See [Front-ends](fortresses.md#front-ends).

## Quick start

Once the front-end is installed, `guardian:install` registers a first fortress: it writes `app/Providers/GuardianServiceProvider.php`, adds it to `bootstrap/providers.php` and, with Inertia, publishes the pages. It asks what the fortress has and its front-end, or takes them as options:

```bash
php artisan guardian:install --preset=product --stack=livewire   # or --preset=basic, --stack=vue, --stack=react
```

It writes nothing when a fortress is registered already, the provider exists, or something is missing (the package of the front-end, or the `HandleInertiaRequests` middleware with Inertia), and tells what to do.

To do it by hand, register a fortress, a set of authentication pages bound to a guard, in a service provider:

```php
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;

public function boot(): void
{
    Guardian::registerFortress(Fortress::make()->product()->default());
}
```

`product()` also asks new users to verify their e-mail, which applies only once your `User` model implements Laravel's `MustVerifyEmail`.

Guardian uses only the users and password reset tables of Laravel: it has no migrations of its own. Plugins bring theirs (only those of the features you enable), so run them after adding one:

```bash
php artisan migrate
```
