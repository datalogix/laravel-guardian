<?php

namespace Datalogix\Guardian;

use Datalogix\Guardian\Commands\InstallCommand;
use Datalogix\Guardian\Commands\LogoutCommand;
use Datalogix\Guardian\Commands\PruneCommand;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Events\PasswordChanged;
use Datalogix\Guardian\Features\Feature;
use Datalogix\Guardian\Framework\FrameworkResolver;
use Datalogix\Guardian\Framework\Inertia\InertiaServiceProvider;
use Datalogix\Guardian\Framework\Inertia\PageTranslations;
use Datalogix\Guardian\Framework\Livewire\LivewireServiceProvider;
use Datalogix\Guardian\Listeners\ClearAccountLoginFailures;
use Datalogix\Guardian\Listeners\ForgetDeletedUser;
use Datalogix\Guardian\Support\Flow\AuthenticationStepInstances;
use Datalogix\Guardian\Support\HumanTime;
use Datalogix\Guardian\Support\Plugins\RegistersPluginFiles;
use Datalogix\Guardian\Support\Registries\EventTypes;
use Datalogix\Guardian\Support\Registries\Identifiers;
use Datalogix\Guardian\Support\Requests\RequestOrigin;
use Datalogix\Guardian\Support\Routing\GuestRedirect;
use Datalogix\Guardian\Support\Routing\NotificationUrls;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Log\Context\Repository as Context;
use Illuminate\Support\Facades\Context as ContextFacade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class GuardianServiceProvider extends ServiceProvider
{
    use RegistersPluginFiles;

    /**
     * Those that undo or list the migrations: they load every one, as one of a feature turned off since it ran must
     * still be found.
     */
    public const ALL_MIGRATIONS_COMMANDS = ['migrate:rollback', 'migrate:reset', 'migrate:status'];

    /**
     * Those that repair or set up the application: a fortress failing its checks, or a stale cached config, must not
     * keep them from running.
     */
    public const MAINTENANCE_COMMANDS = [
        'config:*', 'cache:clear', 'optimize:clear', 'route:clear', 'view:clear', 'package:discover', 'vendor:publish',
    ];

    /**
     * Those that create the tables: the column of the identifier may be one their migrations add.
     */
    public const SCHEMA_COMMANDS = ['migrate', 'migrate:*', 'db:*'];

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/guardian.php', 'guardian');

        // Scoped: each request and job builds a new manager, which starts on the default fortress, so
        // getCurrentFortress() is not null outside the fortresses' routes either.
        $this->app->scoped('guardian', function ($app): GuardianManager {
            $manager = new GuardianManager;
            $manager->setCurrentFortress($app->make(FortressRegistry::class)->findDefault());

            return $manager;
        });
        $this->app->alias('guardian', GuardianManager::class);
        $this->app->singleton(FortressRegistry::class);

        $this->app->singleton(FrameworkResolver::class);
        $this->app->singleton(PageTranslations::class);
        $this->app->scoped(ClearAccountLoginFailures::class);
        $this->app->scoped(AuthenticationStepInstances::class);
        $this->app->scoped(HumanTime::class);
        $this->app->singleton(EventTypes::class, fn (): EventTypes => (new EventTypes)
            ->addAccountEvents(AccountEvent::class)
            ->addLoginMethod('password', fn (): string => __('Logged in'), fn (): string => __('Failed login: wrong password'))
            ->addLoginMethod('register', fn (): string => __('Registered')));
        $this->app->singleton(Identifiers::class, fn (): Identifiers => (new Identifiers)->add(Identifier::class));

        $this->app->register(LivewireServiceProvider::class);
        $this->app->register(InertiaServiceProvider::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole() && $this->app->bound('request')) {
            RequestOrigin::markAsConsole($this->app['request']);
        }

        $this->registerTranslations(__DIR__.'/../resources/lang', 'guardian');

        $this->publishes([
            __DIR__.'/../config/guardian.php' => config_path('guardian.php'),
        ], 'guardian-config');

        $this->app->booted(function (): void {
            $registry = $this->app->make(FortressRegistry::class);
            $registry->seal();

            // Right after installing, before any is registered: every Artisan command must still run, like publishing
            // the config. On the web, the checks below throw `noneRegistered()` while developing.
            if ($this->app->runningInConsole() && $registry->all() === []) {
                return;
            }

            if ($this->validatesFortresses()) {
                // Never on the web: reading the schema would query the database on every request while developing.
                $registry->validate(checksSchema: $this->app->runningInConsole() && ! $this->runningCommand(static::SCHEMA_COMMANDS));
            }

            if (! $this->app->routesAreCached()) {
                $registry->registerRoutes();
            }

            $fortresses = $registry->all();

            $this->loadMigrationsConditionally($fortresses);

            $this->schedulePruningConditionally($fortresses);

            NotificationUrls::register($fortresses);

            $this->forgetDeletedUsersConditionally($fortresses);
            $this->clearAccountLoginFailuresOnPasswordChangeConditionally($fortresses);

            if ($this->app->runningInConsole()) {
                $this->addAboutSection($fortresses);
            }

            GuestRedirect::wrap();
        });

        // Laravel sets its destination of guests again whenever the HTTP kernel is made.
        $this->app->afterResolving(HttpKernel::class, fn () => GuestRedirect::wrap());

        $this->carryCurrentFortressToQueuedJobs();

        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCommand::class,
                PruneCommand::class,
                LogoutCommand::class,
            ]);
        }
    }

    public static function loadsMigrations(): bool
    {
        return config('guardian.migrations') !== false;
    }

    /**
     * In the terminal, but not in the maintenance commands. On the web only while developing, without cached routes:
     * `route:cache` checked those, in the terminal.
     */
    protected function validatesFortresses(): bool
    {
        if ($this->app->runningInConsole()) {
            return ! $this->runningCommand(static::MAINTENANCE_COMMANDS);
        }

        return ! $this->app->routesAreCached() && (config('app.debug') || ! $this->app->isProduction());
    }

    /**
     * @param  array<string, Fortress>  $fortresses
     */
    protected function loadMigrationsConditionally(array $fortresses): void
    {
        if (! static::loadsMigrations()) {
            return;
        }

        // Every one only for those: on migrating, it would add the columns of features nobody uses.
        $loadsAll = $this->runningCommand(static::ALL_MIGRATIONS_COMMANDS);
        $migrations = [];

        foreach ($fortresses as $fortress) {
            foreach ($fortress->getMigrations() as $path => $isUsed) {
                if ($isUsed || $loadsAll) {
                    $migrations[$path] = $path;
                }
            }
        }

        if ($migrations !== []) {
            $this->loadMigrationsFrom(array_values($migrations));
        }
    }

    /**
     * With the domain of the request: the worker has no host, and would link to the first domain of the fortress.
     */
    protected function carryCurrentFortressToQueuedJobs(): void
    {
        ContextFacade::dehydrating(function (Context $context): void {
            if (($fortress = Guardian::getCurrentFortress()) instanceof Fortress) {
                $context->addHidden('guardian.fortress', $fortress->getId());
            }

            if ($domain = Guardian::getCurrentDomain()) {
                $context->addHidden('guardian.domain', $domain);
            }
        });

        ContextFacade::hydrated(function (Context $context): void {
            if ($id = $context->getHidden('guardian.fortress')) {
                // A job queued before its fortress was removed runs with the default.
                rescue(fn () => Guardian::setCurrentFortress(Guardian::getFortress($id)), report: false);
            }

            if ($domain = $context->getHidden('guardian.domain')) {
                Guardian::setCurrentDomain($domain);
            }
        });
    }

    /**
     * Only once the schedule is made: resolving it on every request would cost each one for nothing.
     *
     * @param  array<string, Fortress>  $fortresses
     */
    protected function schedulePruningConditionally(array $fortresses): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) use ($fortresses): void {
            if ($this->schedulesPruning($fortresses)) {
                // With the scheduler on several servers, only one prunes: it needs a cache store with atomic locks.
                $schedule->command('guardian:prune')->daily()->onOneServer()->withoutOverlapping();
            }
        });
    }

    /**
     * @param  array<string, Fortress>  $fortresses
     */
    protected function schedulesPruning(array $fortresses): bool
    {
        return config('guardian.prune.schedule') !== false
            && collect($fortresses)->contains(fn (Fortress $fortress): bool => $fortress->getPrunables() !== []);
    }

    /**
     * @param  array<string, Fortress>  $fortresses
     */
    protected function usesMigrations(array $fortresses): bool
    {
        return collect($fortresses)->contains(fn (Fortress $fortress): bool => in_array(true, $fortress->getMigrations(), true));
    }

    /**
     * `php artisan about`: what each fortress has, to check the configuration without reading it.
     *
     * @param  array<string, Fortress>  $fortresses
     */
    protected function addAboutSection(array $fortresses): void
    {
        AboutCommand::add('Guardian', function () use ($fortresses): array {
            $rows = [];
            $appUrl = config('app.url');
            $appUrl = is_string($appUrl) ? $appUrl : '';

            foreach ($fortresses as $fortress) {
                $location = implode(', ', [...$fortress->getDomains(), '/'.ltrim($fortress->getPath(), '/')]);

                $rows["Fortress {$fortress->getId()}"] = implode(' · ', array_filter([
                    "guard {$fortress->getGuard()}",
                    $fortress->getFramework()->value,
                    $location,
                    $fortress->isDefault() ? 'default' : null,
                ]));

                if ($fortress->getPlugins() !== []) {
                    $rows["Fortress {$fortress->getId()} plugins"] = implode(', ', array_keys($fortress->getPlugins()));
                }

                $rows["Fortress {$fortress->getId()} features"] = collect($fortress->getFeatures())
                    ->filter(fn (Feature $feature): bool => $feature->isEnabled())
                    ->map(fn (Feature $feature): string => $feature->getPage())
                    ->implode(', ');

                // Only a MustVerifyEmail model is asked to verify: required for another one, it goes unnoticed.
                $modelClass = $fortress->findUserModelClass();

                if ($fortress->isEmailVerificationRequired() && $modelClass !== null && ! is_a($modelClass, MustVerifyEmail::class, true)) {
                    $rows["Fortress {$fortress->getId()} e-mail verification"] = "<fg=yellow;options=bold>required, but {$modelClass} does not implement MustVerifyEmail</>";
                }

                // Without a domain, the links of its e-mails are built on app.url: one left on localhost would not open.
                if ($fortress->getDomains() === [] && $fortress->sendsEmails() && ! $this->app->isLocal() && $this->isLoopbackUrl($appUrl)) {
                    $on = $appUrl === '' ? 'the host of the request' : $appUrl;

                    $rows["Fortress {$fortress->getId()} links"] = "<fg=yellow;options=bold>e-mailed on {$on}: set APP_URL or give it a domain()</>";
                }
            }

            return [
                ...$rows,
                'Migrations' => match (true) {
                    ! static::loadsMigrations() => 'not loaded (published)',
                    ! $this->usesMigrations($fortresses) => 'none in use',
                    default => 'loaded',
                },
                'Pruning' => $this->schedulesPruning($fortresses) ? 'scheduled daily' : 'not scheduled',
            ];
        });
    }

    /**
     * Whether `$url` has no host, or one of this machine only, like Laravel's default `http://localhost`.
     */
    protected function isLoopbackUrl(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        return ! is_string($host) || in_array(strtolower(trim($host, '[]')), ['localhost', '127.0.0.1', '::1'], true);
    }

    /**
     * @param  array<string, Fortress>  $fortresses
     */
    protected function clearAccountLoginFailuresOnPasswordChangeConditionally(array $fortresses): void
    {
        if (collect($fortresses)->contains(fn (Fortress $fortress): bool => $fortress->getLoginSettings()->maxAttemptsPerAccount !== false)) {
            Event::listen([PasswordReset::class, PasswordChanged::class], ClearAccountLoginFailures::class);
        }
    }

    /**
     * @param  array<string, Fortress>  $fortresses
     */
    protected function forgetDeletedUsersConditionally(array $fortresses): void
    {
        if (config('guardian.forget_deleted_users') === false) {
            return;
        }

        $models = collect($fortresses)
            ->map(fn (Fortress $fortress): ?string => $fortress->findUserModelClass())
            ->filter(fn (?string $model): bool => $model !== null && is_a($model, Model::class, true))
            ->unique();

        [$forgetAll, $forgetSecrets] = [new ForgetDeletedUser(secretsOnly: false), new ForgetDeletedUser(secretsOnly: true)];

        foreach ($models as $model) {
            // The methods of SoftDeletes, looked for by name so the calls are known to exist.
            if (method_exists($model, 'softDeleted') && method_exists($model, 'forceDeleted')) {
                $model::softDeleted($forgetSecrets);
                $model::forceDeleted($forgetAll);

                continue;
            }

            $model::deleted($forgetAll);
        }
    }
}
