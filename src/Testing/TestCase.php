<?php

namespace Datalogix\Guardian\Testing;

use Closure;
use Datalogix\Guardian\Contracts\AccountEventType;
use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Livewire\LivewireAdapter;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\GuardianServiceProvider;
use Datalogix\Guardian\Support\Requests\IpLocation;
use Datalogix\Guardian\Support\Requests\RequestOrigin;
use Datalogix\Guardian\Support\Routing\GuestRedirect;
use Datalogix\Guardian\Testing\Fixtures\Prunables\RecordingPrunable;
use Datalogix\Guardian\Testing\Fixtures\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Support\Testing\Fakes\EventFake;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\ServiceProvider as InertiaServiceProvider;
use Livewire\Livewire;
use Livewire\LivewireServiceProvider;
use LogicException;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

abstract class TestCase extends OrchestraTestCase
{
    /**
     * @var (Closure(): array<int, Fortress>)|null
     */
    private ?Closure $fortressesUsing = null;

    /**
     * From the configuration of an application until it registers its fortresses, so withFortresses() is accepted even
     * while $this->app is still the previous, booted one, as when a test calls refreshApplication().
     */
    private bool $creatingApplication = false;

    protected function setUp(): void
    {
        parent::setUp();

        // Actions are called without a response to defer to.
        $this->withoutDefer();

        // Under PHPUnit the app runs in the console, so the provider marks its request as the console's: tests act as
        // a browser.
        $this->app['request']->attributes->remove(RequestOrigin::CONSOLE_ATTRIBUTE);

        // Inertia's default root view, "app", doesn't exist in Testbench.
        if (class_exists(Inertia::class)) {
            Inertia::setRootView('guardian-tests::inertia-root');
        }
    }

    protected function tearDown(): void
    {
        // Static state outlives the application between tests: reset what Guardian and its fixtures let a test change.
        // A plugin resets its own in its tearDown(), before parent::tearDown().
        ResetPassword::$createUrlCallback = null;
        VerifyEmail::$createUrlCallback = null;
        GuestRedirect::forget();
        IpLocation::using(null);
        LivewireAdapter::useTallkit(null);
        RecordingPrunable::$runs = [];
        // Kept by Laravel across applications: what one test published, like the tallkit views of a test that boots
        // before being skipped, would show up in the next.
        ServiceProvider::$publishes = [];
        ServiceProvider::$publishGroups = [];

        parent::tearDown();
    }

    /**
     * Livewire and Inertia are optional, so only the installed ones are registered.
     */
    protected function getPackageProviders($app): array
    {
        return [
            ...array_filter([LivewireServiceProvider::class, InertiaServiceProvider::class], class_exists(...)),
            GuardianServiceProvider::class,
        ];
    }

    /**
     * Before any environment hook: the defineEnvironment() of a Pest file runs before getEnvironmentSetUp(), so what it
     * sets must not be overwritten by these defaults.
     */
    protected function resolveApplicationConfiguration($app)
    {
        $this->creatingApplication = true;

        // Before the providers register the views of the set it picks.
        LivewireAdapter::useTallkit($this->usesTallkit());

        parent::resolveApplicationConfiguration($app);

        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('cache.default', 'array');
        $app['config']->set('session.driver', 'array');
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');

        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('app.name', 'Guardian Tests');
        $app['config']->set('auth.timebox_duration', 0);
        $app['config']->set('guardian.framework', class_exists(Livewire::class) ? Framework::Livewire : Framework::Inertia);

        // DB_CONNECTION picks MySQL, MariaDB or Postgres instead of SQLite in memory.
        if (in_array($connection = getenv('DB_CONNECTION'), ['mysql', 'mariadb', 'pgsql'], true)) {
            $app['config']->set('database.default', $connection);
        }
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['view']->addNamespace('guardian-tests', __DIR__.'/Fixtures/views');

        if ($this->usesFixtureViews()) {
            foreach ([__DIR__.'/Fixtures/views/guardian', ...array_reverse($this->fixtureViewPaths())] as $path) {
                $app['view']->prependNamespace('guardian', $path);
            }
        }

        // What Application::configure()->withEvents() registers in every Laravel 11+ app.
        $app['events']->listen(Registered::class, SendEmailVerificationNotification::class);
        // A database outside memory outlives the test: every test starts from no tables.
        if ($app['db']->connection()->getDatabaseName() !== ':memory:') {
            $app['db']->connection()->getSchemaBuilder()->dropAllTables();
        }

        $this->runMigration(__DIR__.'/database/migrations/0000_00_00_000000_create_users_table.php');

        // On booting, once every environment hook ran, like the defineEnvironment() of a Pest file choosing them.
        $app->booting(fn () => $this->registerFortresses());
    }

    private function registerFortresses(): void
    {
        $this->creatingApplication = false;

        // Normalized like the fortresses' own, so one given with `..` does not run again below.
        $ran = array_map(Fortress::migrationPath(...), $this->packageMigrationPaths());

        foreach ($ran as $path) {
            $this->runMigration($path);
        }

        foreach ($this->fortressesForCurrentTest() as $fortress) {
            Guardian::registerFortress($fortress);
        }

        // Those of the features the fortresses use, like the provider loads them: after registering, as a migration
        // may read the fortresses, like the model of their users.
        foreach (Guardian::getFortresses() as $fortress) {
            foreach ($fortress->getMigrations() as $path => $isUsed) {
                if ($isUsed && ! in_array($path, $ran, true)) {
                    $this->runMigration($ran[] = $path);
                }
            }
        }
    }

    /**
     * The fortresses to register instead of those of fortresses(), chosen before the application boots: from the
     * defineEnvironment() of a Pest file, or the defineEnvironment() or a #[DefineEnvironment] method of a test class.
     *
     * @param  Closure(): array<int, Fortress>  $fortresses
     *
     * @throws LogicException When the application already booted.
     */
    public function withFortresses(Closure $fortresses): void
    {
        if (! $this->creatingApplication && $this->app?->isBooted()) {
            throw new LogicException('The fortresses are registered once the application boots: choose them in defineEnvironment().');
        }

        $this->fortressesUsing = $fortresses;
    }

    /**
     * Registered once the application boots, unless withFortresses() chose others.
     *
     * @return array<int, Fortress>
     */
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()];
    }

    /**
     * The views and the status of tallkit (true, which needs tallkit installed and its TALLKitServiceProvider added to
     * getPackageProviders()) or of plain Blade (false, even with tallkit installed, so a test gives the same result
     * either way); null picks them by whether tallkit is installed.
     */
    protected function usesTallkit(): ?bool
    {
        return false;
    }

    /**
     * Bare views under `guardian::` placing the slots where the bundled ones do (the page its top, before and after
     * slots, the layout none), so the tests don't depend on their markup; false renders the bundled set.
     */
    protected function usesFixtureViews(): bool
    {
        return true;
    }

    /**
     * The plugin's own views under `guardian::`, found before Guardian's fixtures, while usesFixtureViews() is true.
     *
     * @return array<int, string>
     */
    protected function fixtureViewPaths(): array
    {
        return [];
    }

    /**
     * @return array<int, Fortress>
     */
    protected function fortressesForCurrentTest(): array
    {
        return $this->fortressesUsing instanceof Closure ? ($this->fortressesUsing)() : $this->fortresses();
    }

    /**
     * Migrations run before the fortresses are registered, besides those their features declare, which run after.
     *
     * @return array<int, string>
     */
    protected function packageMigrationPaths(): array
    {
        return [];
    }

    /**
     * The migration files of a directory, in the order they run, like those of the plugin for
     * `packageMigrationPaths()`.
     *
     * @return list<string>
     */
    protected function migrationsIn(string $directory): array
    {
        $files = glob($directory.'/*.php') ?: [];
        sort($files);

        return $files;
    }

    /**
     * The names of the migrations Artisan would find, those of the directories loaded included, like a plugin loads
     * its own while rolling back.
     *
     * @return list<string>
     */
    protected function loadedMigrations(): array
    {
        $migrator = $this->app->make('migrator');

        return array_keys($migrator->getMigrationFiles($migrator->paths()));
    }

    protected function runMigration(string $path): void
    {
        (require $path)->up();
    }

    /**
     * Whether a rollback drops the columns GuardianColumns::mark() added to a table of the application: not on SQLite
     * and SQL Server, which keep no column comments to tell them apart.
     */
    protected function dropsColumnsOnRollback(?string $connection = null): bool
    {
        return ! in_array(Schema::connection($connection)->getConnection()->getDriverName(), ['sqlite', 'sqlsrv'], true);
    }

    /**
     * The rate limit error of the given exception, whatever the seconds left. The exception needs a static
     * rateLimited(int $seconds).
     */
    protected function expectRateLimited(string $exception): void
    {
        $this->expectException($exception);
        $this->expectExceptionMessageMatches($this->rateLimitedPattern($exception));
    }

    /**
     * The message of `rateLimited()` of the exception, whatever the time left in it: one second reads in the singular.
     */
    protected function rateLimitedPattern(string $exception): string
    {
        $messages = array_map(
            fn (int $seconds): ?string => preg_replace('/\\d+/', '\\d+', preg_quote($exception::rateLimited($seconds)->getMessage(), '/')),
            [1, 60],
        );

        return '/^(?:'.implode('|', array_unique($messages)).')$/';
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function createUser(array $attributes = []): User
    {
        return User::create([
            'name' => 'Test User',
            // Stored the way Guardian stores it: in lower case.
            'email' => Str::lower(Str::random(12)).'@example.com',
            'password' => Hash::make('password'),
            ...$attributes,
        ]);
    }

    /**
     * A new user, logged in, with a verified e-mail unless the attributes say otherwise, and with the password just
     * confirmed when `$confirmPassword`.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function loginNewUser(array $attributes = [], bool $confirmPassword = false): User
    {
        $user = $this->createUser(['email_verified_at' => now(), ...$attributes]);
        $this->actingAs($user);

        if ($confirmPassword) {
            Guardian::markPasswordConfirmed();
        }

        return $user;
    }

    /**
     * The errors of the ValidationException the callback throws, failing when it throws none.
     *
     * @param  callable(): mixed  $callback
     * @return array<string, array<int, string>>
     */
    protected function validationErrorsOf(callable $callback): array
    {
        try {
            $callback();
        } catch (ValidationException $exception) {
            return $exception->errors();
        }

        $this->fail('No validation error was thrown.');
    }

    /**
     * The first recorded event of the type, of the user and with exactly these details when given.
     * Needs `Event::fake([AccountEventRecorded::class])` before what records it.
     *
     * @param  array<string, mixed>|null  $details
     */
    protected function assertAccountEventRecorded(AccountEventType $type, ?Model $user = null, ?array $details = null): AccountEventRecorded
    {
        $recorded = $this->recordedAccountEvents($type, $user, $details);

        $this->assertNotEmpty($recorded, "The [{$type->value}] account event was not recorded.");

        return $recorded[0];
    }

    /**
     * Without a type, that no account event was recorded at all.
     *
     * @param  array<string, mixed>|null  $details
     */
    protected function assertAccountEventNotRecorded(?AccountEventType $type = null, ?Model $user = null, ?array $details = null): void
    {
        $this->assertEmpty(
            $this->recordedAccountEvents($type, $user, $details),
            $type instanceof AccountEventType ? "The [{$type->value}] account event was recorded." : 'An account event was recorded.',
        );
    }

    /**
     * @param  array<string, mixed>|null  $details
     * @return array<int, AccountEventRecorded>
     */
    protected function recordedAccountEvents(?AccountEventType $type = null, ?Model $user = null, ?array $details = null): array
    {
        $this->assertInstanceOf(EventFake::class, Event::getFacadeRoot(), 'Call Event::fake([AccountEventRecorded::class]) first.');

        return Event::dispatched(AccountEventRecorded::class, fn (AccountEventRecorded $event): bool => (! $type instanceof AccountEventType || $event->type === $type)
            && (! $user instanceof Model || $event->user->is($user))
            && ($details === null || $event->details === $details))
            ->map(fn (array $arguments) => $arguments[0])
            ->values()
            ->all();
    }
}
