# Testing a plugin

`Datalogix\Guardian\Testing\TestCase` is the base of Guardian's own tests, open to the plugins. It needs `orchestra/testbench` (`composer require --dev orchestra/testbench`), and runs on SQLite in memory: `DB_CONNECTION=mysql|mariadb|pgsql` (with the usual `DB_*` variables) runs it on a real database, emptied before each test.

```php
use Datalogix\Guardian\Testing\TestCase as GuardianTestCase;

abstract class TestCase extends GuardianTestCase
{
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), PlansServiceProvider::class];
    }

    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->plugin(PlansPlugin::make())];
    }
}
```

In a Pest suite, bind it to the tests in `tests/Pest.php`, like `pest()->extend(Tests\TestCase::class)->in('Feature');`.

## What it sets up

- **Providers.** Guardian's, and Livewire's and Inertia's when they are installed: add the one of the plugin to `getPackageProviders()`.
- **Users.** The `users` and `password_reset_tokens` tables and the `Testing\Fixtures\User` model as the provider of `web`. `createUser(['name' => 'Ana'])` creates one with the password `password` and a random e-mail in lower case.
- **Migrations.** Those the features of the fortresses declare with `migration()`, like the provider loads them, run once the fortresses are registered. `packageMigrationPaths()` adds others, run before them, like one the plugin only publishes: `migrationsIn($directory)` gives the files of a directory in order, like `[...$this->migrationsIn(dirname(__DIR__).'/database/migrations'), ...parent::packageMigrationPaths()]`.
- **Fortresses.** Those of `fortresses()`, by default `Fortress::make()->basic()`, registered once the application boots. Registering one inside a test throws, as the routes are already registered: `withFortresses()` registers others, called before the application boots, from `defineEnvironment()` (once the application booted, it throws a `LogicException`). In a Pest file, Testbench's `defineEnvironment()` (from `orchestra/pest-plugin-testbench`) chooses them for every test of the file, so a test needing other fortresses goes in a file of its own:

```php
use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(PlansPlugin::make(trial: false))]);
});

it('offers no trial', function () {
    // ...
});
```

In a test class, Testbench's `#[DefineEnvironment('withoutTrial')]` does it for one test:

```php
use Orchestra\Testbench\Attributes\DefineEnvironment;

protected function withoutTrial($app): void
{
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(PlansPlugin::make(trial: false))]);
}

#[DefineEnvironment('withoutTrial')]
public function test_no_trial_is_offered(): void
{
    // ...
}
```

- **Front-end.** Livewire when it is installed, Inertia otherwise; `Fortress::make()->inertia()` picks one for a fortress. Inertia pages render in the bare root view `guardian-tests::inertia-root`.
- **Views.** The Livewire views are bare ones, so tests don't depend on the markup: give the plugin its own under `guardian::` by returning their directories from `fixtureViewPaths()` (found before Guardian's, the first one first), or return `false` from `usesFixtureViews()` to render the bundled ones, those in plain Blade without tallkit and those of tallkit with it. Whether tallkit is installed or not, the tests use plain Blade and its status, so they give the same result in both cases: a test case rendering the tallkit set returns `true` from `usesTallkit()`, with tallkit installed and `TALLKit\TALLKitServiceProvider` added to `getPackageProviders()` (`null` picks the set by whether tallkit is installed).

```php
protected function fixtureViewPaths(): array
{
    return [__DIR__.'/Fixtures/views/guardian'];
}
```

`Testing\Concerns\RendersBladeViews` and `RendersTallkitViews` do that for the bundled views of one set each, with `AssertsTranslatedPages`, and skip a test when its set isn't the one in use, so Guardian and its plugins test both in `tests/Blade` and `tests/Tallkit`, bound in `tests/Pest.php`:

```php
pest()->extend(TestCase::class)->use(RendersTallkitViews::class)->group('tallkit')->in('Tallkit');
pest()->extend(TestCase::class)->use(RendersBladeViews::class)->in('Blade');
```

- **Time.** `auth.timebox_duration` is `0`, so failed logins don't wait.
- **Static state.** The URLs of the reset and verification e-mails, the guest redirect, the resolver of `IpLocation`, `LivewireAdapter::useTallkit()` and `RecordingPrunable::$runs` are reset after each test; a plugin resets its own in its `tearDown()`, before `parent::tearDown()`. They are reset even when `setUp()` failed.

## Helpers

- `loginNewUser(['name' => 'Ana'])` creates a user with a verified e-mail (`['email_verified_at' => null]` leaves it unverified) and acts as it; `loginNewUser(confirmPassword: true)` also marks the password as just confirmed.
- `runMigration($path)` runs one migration file, like one the plugin publishes for the application.
- `loadedMigrations()` gives the names of the migrations Artisan would find, the directories loaded included, like those a plugin loads while rolling back (`expect($this->loadedMigrations())->toContain('2026_06_01_000000_create_plans_table')`).
- `dropsColumnsOnRollback($connection)` tells whether rolling back drops the columns a migration added to a table of the application (not on SQLite and SQL Server, which keep no comments), for a test of a rollback.
- `validationErrorsOf(fn () => app(ChoosePlan::class)(['plan' => 'nope']))` gives the errors of the `ValidationException` thrown, and fails when there is none.
- `assertAccountEventRecorded(PlanAccountEvent::PlanChanged, $user, ['plan' => 'pro'])` checks that the event was recorded, of that user and with exactly those details when given, and returns the first one, to check the rest of it (`->mailTo`, `->notifyUser`, part of `->details`). `assertAccountEventNotRecorded(PlanAccountEvent::PlanChanged)` checks the opposite, and without arguments that no account event was recorded at all. `recordedAccountEvents($type, $user, $details)` returns those that match, to count them. All three read the faked events: call `Event::fake([AccountEventRecorded::class])` before what records them, which also keeps the listeners of other plugins from running.
- `expectRateLimited(PlansException::class)` expects the rate limit error of that exception, whatever the seconds left. The exception needs a `static rateLimited(int $seconds)`, like those of Guardian (`HasRateLimitedMessage` gives the message, not the method). `rateLimitedPattern(PlansException::class)` is the same message as a regular expression, for a test that goes on after catching it.
- `Testing\Concerns\MakesInertiaRequests` gives `inertiaGet()`, `inertiaPost()` and `inertiaDelete()`, and `assertInertiaPage($response, 'Guardian/PlanChoice', ['plans.0.name' => 'Pro'])` checks the component and the props by their path.
- `Testing\Concerns\AssertsTranslatedPages` gives `assertRendersInBothLanguages(fn () => $this->get($url), ['Choose a plan'])`: the page in English, then in Portuguese, each line translated and shown. A line with replacements is `['Continue with :provider', ['provider' => 'GitHub']]`, and a third argument lists what is shown alike in both, like the names of providers. `assertRendersLines($response, $lines)` checks one response shows the lines, with no missing component.
- `Testing\Concerns\ChecksPageTranslations`, used by a plain PHPUnit test in `tests/Unit` (it doesn't boot Laravel), checks the lines of the Inertia pages, of the Livewire views and of the PHP code in `src` (those written in `__()`, `trans_choice()` or `Status::flash()`, so a line chosen at runtime is written in one of those calls for each choice; keys of Laravel's own files, like `auth.throttle`, are left out), a call with its line on the next line included: each one translated in every `resources/lang/*.json`, the placeholders and the number of plural forms (`|`) kept, and `resources/lines.json` holding exactly the lines the pages pass to `t()`. `pagesPath()`, `viewsPath()`, `phpPath()`, `langPath()` and `linesFilePath()` change where they are; a package without pages, views or PHP code skips their checks.

```php
use Datalogix\Guardian\Testing\Concerns\ChecksPageTranslations;
use PHPUnit\Framework\TestCase;

class TranslationsTest extends TestCase
{
    use ChecksPageTranslations;

    protected static function packagePath(): string
    {
        return dirname(__DIR__, 2);
    }

    // Lines the pages, the views and the PHP code have: the test fails when the scan misses any of them.
    protected static function knownPageLines(): array
    {
        return ['Choose a plan'];
    }

    protected static function knownViewLines(): array
    {
        return ['Choose a plan'];
    }

    protected static function knownPhpLines(): array
    {
        return ['Plan changed'];
    }
}
```

- `Testing\Concerns\ChecksPublishedTranslations` gives `assertPublishedTranslationsWin('guardian-plans', dirname(__DIR__, 2).'/resources/lang')`: for each `{locale}.json` there, the first line published to `lang/vendor/guardian-plans` wins over the bundled one while the second stays translated, as `registerTranslations()` promises; the published files are deleted afterwards.
- The fixtures of Guardian, under `Datalogix\Guardian\Testing\Fixtures`, are there to reuse:
    - `User`, the model of the `users` table; `Admin`, a second model, which needs an `admins` table, a provider and a guard the test sets up; `OtherConnectionAdmin`, on an `admins` connection; `SoftDeletingUser`, which needs a `deleted_at` column; `UserWithoutEmailVerification`, a user model without `MustVerifyEmail`; `BareGuard`, a guard without `getProvider()` that never has a user; `ProviderlessGuard`, a guard without `getProvider()` holding a logged-in user, which checks the credentials itself.
    - `Steps\AcceptTermsStep`, an authentication step keeping a state of its own (users named "Needs Terms" accept the terms), and `Steps\AcceptTermsResponse`, the response of its page (`getResponse()`), redirecting to `/terms`, what `$result->toResponse(...)` gives while the login waits on the step.
    - `Plugins\DashboardPlugin`, a plugin adding a logged-in page (`Features\DashboardFeature`, `Livewire\Dashboard`, `Inertia\DashboardController`); `Prunables\RecordingPrunable`, a prunable recording its runs in `RecordingPrunable::$runs`, emptied after each test.
    - `Enums\PlanAccountEvent`, account and security events of a plugin; `Enums\RecoveryAddressAccountEvent`, a security event a password reset doesn't undo; `Enums\CpfIdentifier`, an identifier with a mask.
    - `Actions\ChangePassword`, a password change through `SavesNewPassword`; `RecordingTimebox`, a `Timebox` recording how it was called.
    - The views under `guardian-tests::`, like `guardian-tests::app.authenticated`, a bare logged-in layout.

## Optional packages

A test needing Livewire or Inertia carries the group `livewire` or `inertia`, so a CI job without that package runs `--exclude-group` on it: `pest()->group('livewire')` at the top of a Pest file, `->group('livewire')` on one test, or `pest()->extend(...)->group('inertia')->in('Inertia')` in `tests/Pest.php` for a folder. A test class carries `#[Group('livewire')]` itself, as PHPUnit doesn't inherit the group of a parent class.

## Tooling and CI

Guardian's plugins use the tooling of the core, with the same scripts:

- `composer test` runs Pest, and `XDEBUG_MODE=coverage vendor/bin/pest --coverage --min=100` checks the coverage CI requires.
- `composer lint` only checks: Pint (`--test --blade`, which needs `npm install` first), PHPStan (Larastan level 6, from `phpstan.neon.dist`, without a baseline) and Rector (`--dry-run`, with the sets of the core's `rector.php` and its skips of the rules that change behaviour). `composer format` applies Rector and Pint.
- A plugin with Inertia pages has `npm run lint` (ESLint and Prettier, checking), `npm run typecheck` (vue-tsc and tsc, against the components of the core in `vendor/`) and `npm run format`. They use npm, with `package-lock.json` committed, on the Node versions of `engines.node`.

`composer.json` takes the core, and the plugins it depends on, from the sibling directories through path repositories whose URL is a glob, like `../{laravel-guardian}`: Composer skips a glob that matches nothing, so without those directories, as in CI, the packages come from Packagist.

In CI, `.github/workflows/datalogix.yml` calls the pipeline of `datalogix/workflows` like the core's: the PHP and Laravel matrix with prefer-lowest, 100% coverage, Pint, PHPStan, Rector and the npm scripts. It also holds, as inputs of that pipeline:

- `variants`: the tests without each optional package (`remove`, with its `--exclude-group` in `args`), on the newest and, with `lowest: true`, the lowest combination, and, for a plugin with inertia-laravel among its dev dependencies, with inertia-laravel 2 (prefer-lowest installs the lowest 2.x and prefer-stable the newest 3.x);
- `database` and `database-on: newest`, for a plugin with migrations: the tests once on MySQL, MariaDB and PostgreSQL, on the newest combination;
- `js-composer: true`, for a plugin with pages: the typecheck reads the core in `vendor/`, which the `js` job then installs.

```yaml
with:
    laravel: '["^12.71", "^13.40"]'
    js-composer: true
    database: '["sqlite", "mysql", "mariadb", "postgres"]'
    database-on: newest
    variants: |
        [
          {"name": "no-livewire", "remove": "livewire/livewire", "args": "--exclude-group=livewire", "lowest": true},
          {"name": "no-inertia", "remove": "inertiajs/inertia-laravel", "args": "--exclude-group=inertia", "lowest": true},
          {"name": "no-front-end", "remove": "livewire/livewire inertiajs/inertia-laravel", "args": "--exclude-group=livewire --exclude-group=inertia tests/Unit", "lowest": true},
          {"name": "inertia-v2", "require": "inertiajs/inertia-laravel:^2.0"}
        ]
```

A plugin without inertia-laravel has only the `no-livewire` variant, with `tests/Unit` in its `args`, as a fortress with features can't boot without any front-end.

`.github/workflows/tests.yml` holds the rest: the typecheck of the pages on the Inertia 2 clients and the `tallkit` group, with the tallkit version the core's `tests.yml` pins in its `TALLKIT` variable. These jobs live in the core's reusable workflow, `.github/workflows/plugin.yml`, so the plugin's `tests.yml` only calls it and says what the plugin has:

```yaml
jobs:
    tests:
        uses: datalogix/laravel-guardian/.github/workflows/plugin.yml@main
        with:
            inertia-pages: true # typecheck the pages on the Inertia 2 clients
            tallkit: true # render the Livewire views with tallkit (the tallkit group)
```

The jobs an input turns off are skipped, and the `All extra checks` job, the one for the branch protection to require, fails only if one of the others failed.
