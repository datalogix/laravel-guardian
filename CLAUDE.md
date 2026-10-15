# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Commands

```bash
composer test                                  # vendor/bin/phpunit (with coverage; add --no-coverage to go faster)
vendor/bin/phpunit --no-coverage --filter LoginTest
vendor/bin/phpunit --no-coverage tests/Feature/AboutCommandTest.php
vendor/bin/phpunit --no-coverage --testsuite Unit
composer lint                                  # Pint
pnpm run lint && pnpm run typecheck            # ESLint + vue-tsc/tsc on the bundled Inertia pages
```

- `composer.json` takes `datalogix/laravel-guardian-plugin-kit` from the sibling folder `../laravel-guardian-plugin-kit` (symlinked path repository). The test base class lives there, so changing it means editing that repo; CI swaps it for the GitHub repo.
- Tests run on SQLite in memory. `DB_CONNECTION=mysql|mariadb|pgsql` (with the usual `DB_*` vars) runs them on a real database, as CI does.
- Groups: `livewire` and `inertia` tests are excluded in CI jobs that remove that package (`--exclude-group`), so a test needing one of them must carry the group. `tests/Tallkit` renders the bundled Livewire views and is skipped without `datalogix/tallkit`; each class needs `#[Group('tallkit')]` itself (PHPUnit doesn't inherit it).
- `tests/Unit` must not boot Laravel (`UnitTestsAreIsolatedTest` enforces it); anything needing the app goes in `tests/Feature`.

## Architecture

Guardian is an authentication package for Laravel 12/13 built as a small core plus plugins (separate `laravel-guardian-*` packages). The core exposes extension points instead of hard-coding features; plugins and the application use the same ones. The user docs in `docs/` describe every public API and are kept in sync with the code.

- **Fortress** (`src/Fortress.php`): one authentication flow bound to a guard, with its own id, path/domain, front-end, features and plugins. The class is only a list of `Concerns\Has*` traits, each owning one area (login, sign-up, middleware, authentication steps, session checks, prunables...). Fluent methods only change what they are given (`null` keeps the current value), so presets (`basic()`, `admin()`, `product()`) and later calls compose in any order.
- **Registry and facade**: `Guardian` is a facade over `GuardianManager` (`'guardian'`), which holds a `FortressRegistry`. `Guardian::` calls go to the fortress of the current request, or the default one. Exactly one fortress is the default.
- **Service provider** (`GuardianServiceProvider`): once the app boots, validates every fortress (throwing the `*ConfigurationException`s), loads only the migrations of the features in use, registers routes, schedules `guardian:prune`, and adds the `php artisan about` section. A fortress itself boots lazily, on the first request to one of its routes (`SetUpFortress` middleware).
- **Features** (`src/Features`): a page or set of routes, subclass of `Feature`. Each has a route action, slug, name, `Responsable` response and rate limit. The business logic is in `src/Actions`, and the post-success responses in `src/Http/Responses`. Both are resolved through the container so they can be swapped.
- **Front-ends** (`src/Framework`): a `FrameworkAdapter` per front-end (`LivewireAdapter`, `InertiaAdapter`) maps page keys (`login`, `sign-up`, `forgot-password`...) to Livewire components or Inertia controllers and registers their routes. Livewire views and Inertia Vue/React pages live under each adapter's `resources/`. Inertia pages translate with `t()` from `lines.json`. Both packages are optional (`suggest`): code must work when either is missing.
- **Sign-in flow**: after the credentials are checked, `Support/PostAuthenticationFlow` runs the fortress's ordered authentication steps (`Contracts\AuthenticationStep`, e.g. two-factor from a plugin), then `beforeSignIn`/`afterSignIn` hooks, and then the signed-in requirements (e.g. e-mail verification) before the intended page.
- **Account events**: `recordAccountEvent()` dispatches `AccountEventRecorded`. Guardian only records it: plugins (activity, notifications) store it or tell the user. Event enums implement `AccountEventType`/`SecurityEventType` and are registered with `Guardian::registerAccountEvents()`.
- **Plugin lifecycle**: `Contracts\Plugin` has `register($fortress)` (when added, during the fluent chain), `boot($fortress)` (on each request the fortress serves) and `validate($fortress)` (once all fortresses are registered). `AbstractPlugin` and the shared test base are in the plugin kit.

## Conventions

- The package is unreleased: breaking changes are done directly (commits like `refactor!:`), with no `@deprecated` shims or fallbacks.
- English texts are the translation keys; new strings also go in `resources/lang/pt_BR.json`. `tests/Unit/TranslationsTest.php` checks that every line of the pages is translated and keeps its placeholders.
