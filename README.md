# Laravel Guardian

[![Latest Stable Version](https://poser.pugx.org/datalogix/laravel-guardian/version)](https://packagist.org/packages/datalogix/laravel-guardian)
[![Total Downloads](https://poser.pugx.org/datalogix/laravel-guardian/downloads)](https://packagist.org/packages/datalogix/laravel-guardian)
[![tests](https://github.com/datalogix/laravel-guardian/workflows/tests/badge.svg)](https://github.com/datalogix/laravel-guardian/actions)
[![codecov](https://codecov.io/gh/datalogix/laravel-guardian/branch/main/graph/badge.svg)](https://codecov.io/gh/datalogix/laravel-guardian)
[![License](https://poser.pugx.org/datalogix/laravel-guardian/license)](https://packagist.org/packages/datalogix/laravel-guardian)

> Authentication for Laravel: login, sign-up, password reset, and e-mail verification, with a Livewire or an Inertia front-end, and [plugins](docs/plugins.md) for the rest.

## Installation

Requires PHP 8.2 or later and Laravel 12 or 13 (any release but 12.69.0).

```bash
composer require datalogix/laravel-guardian
```

Then install the front-end you use.

Livewire front-end (default), Livewire 4.4 or later:

```bash
composer require livewire/livewire
```

Inertia front-end, `inertiajs/inertia-laravel` 2 or 3 (the bundled pages need `@inertiajs/vue3` or `@inertiajs/react` 3.8 or later, with Vue 3.5 or React 19):

```bash
composer require inertiajs/inertia-laravel
```

The bundled Livewire views use [`datalogix/tallkit`](https://github.com/datalogix/tallkit). Install it, or publish the views and write your own.

## Features

- 🔑 **Login & logout** with remember-me, limits [per IP address and per account](docs/sign-in.md#failed-attempts)
- 📝 **[Sign-up](docs/sign-in.md#sign-up)** by e-mail, username, login or [the identifier of a plugin](docs/plugins.md#identifiers), like a CPF
- 🔁 **[Passwords](docs/passwords.md)**: reset, confirmation and update
- ✉️ **[E-mail verification](docs/sign-in.md#e-mail-verification)**
- 👤 **[Signed-in users](docs/users.md)**: sessions, what happens to an account, deleted users, and [signing a user out everywhere](docs/users.md#signing-a-user-out-everywhere)
- 🚨 **[Security events](docs/users.md#security-events)**, for the plugins to tell the users
- 🧩 **[Plugins](docs/plugins.md)**: add features from packages, or your own, through the extension points of Guardian
- 🏰 **[Multiple fortresses](docs/fortresses.md)**: independent flows per guard, domain or path, with a Livewire or an Inertia front-end, listed by `php artisan about`
- 🧰 **[Artisan commands](docs/fortresses.md#commands)** to sign out and prune, and to cache the Livewire components (`guardian:cache-components`, `guardian:clear-cached-components`)
- 🇧🇷 **[Brazilian Portuguese translation](docs/fortresses.md#translations)**

## Quick start

Register a fortress, an authentication flow bound to a guard, in a service provider:

```php
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;

public function boot(): void
{
    Guardian::registerFortress(Fortress::make()->product()->default());
}
```

Run the migrations (only those of the features you enable):

```bash
php artisan migrate
```

## Documentation

- [Fortresses](docs/fortresses.md): presets, guards, routes, middleware, front-ends, layouts, configuration, translations, commands and production
- [Signing in](docs/sign-in.md): failed attempts, sign-up, e-mail verification and validation rules
- [Passwords](docs/passwords.md): reset, confirmation and update
- [Signed-in users](docs/users.md): pages of a signed-in user, sessions, account events (security events among them) and deleted users
- [Plugins](docs/plugins.md): using them, and writing one with the extension points of Guardian
