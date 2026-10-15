<?php

namespace Datalogix\Guardian;

use Closure;
use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Enums\IdentifierKey;
use Datalogix\Guardian\Events\PasswordChanged;
use Datalogix\Guardian\Exceptions\UnsupportedAuthGuardException;
use Datalogix\Guardian\Features\Feature;
use Datalogix\Guardian\Framework\FrameworkResolver;
use Datalogix\Guardian\Framework\Inertia\InertiaServiceProvider;
use Datalogix\Guardian\Framework\Inertia\PageTranslations;
use Datalogix\Guardian\Framework\Livewire\LivewireServiceProvider;
use Datalogix\Guardian\Support\EventTypes;
use Datalogix\Guardian\Support\GuestRedirect;
use Datalogix\Guardian\Support\Identifiers;
use Datalogix\Guardian\Support\Pruning;
use Datalogix\Guardian\Support\RequestOrigin;
use Datalogix\Guardian\Support\UserData;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Log\Context\Repository as Context;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Context as ContextFacade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class GuardianServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/guardian.php', 'guardian');

        $this->app->scoped('guardian', fn () => new GuardianManager);
        $this->app->alias('guardian', GuardianManager::class);
        $this->app->singleton(FortressRegistry::class, fn () => new FortressRegistry);

        $this->app->singleton(FrameworkResolver::class);
        $this->app->singleton(PageTranslations::class);
        $this->app->singleton(EventTypes::class, fn () => (new EventTypes)
            ->addAccountEvents(AccountEvent::class)
            ->addSignInMethod('sign_up', fn () => __('Signed up')));
        $this->app->singleton(Identifiers::class, fn () => (new Identifiers)->add(IdentifierKey::class));

        $this->app->register(LivewireServiceProvider::class);
        $this->app->register(InertiaServiceProvider::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole() && $this->app->bound('request')) {
            RequestOrigin::markAsConsole($this->app['request']);
        }

        // Laravel reads JSON translations only from the paths registered and the app's lang/: the published files
        // are registered after the bundled ones to win over them, and the app's lang/{locale}.json still wins over both.
        $this->loadJsonTranslationsFrom(__DIR__.'/../resources/lang');
        $this->loadJsonTranslationsFrom($this->app->langPath('vendor/guardian'));

        $this->publishes([
            __DIR__.'/../config/guardian.php' => config_path('guardian.php'),
        ], 'guardian-config');

        $this->publishes([
            __DIR__.'/../resources/lang' => $this->app->langPath('vendor/guardian'),
        ], 'guardian-lang');

        app()->booted(function () {
            // Right after installing, before any is registered: artisan (package:discover, vendor:publish) must still run.
            if ($this->app->runningInConsole() && app(FortressRegistry::class)->all() === []) {
                return;
            }

            app(FortressRegistry::class)->validate();

            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

            $fortresses = app(FortressRegistry::class)->all();

            $this->loadMigrationsConditionally($fortresses);

            $this->schedulePruningConditionally($fortresses);

            $this->registerNotificationUrlsConditionally($fortresses);

            $this->forgetDeletedUsersConditionally($fortresses);
            $this->clearAccountFailuresOnPasswordChangeConditionally($fortresses);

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
                Commands\PruneCommand::class,
                Commands\SignOutCommand::class,
            ]);
        }
    }

    protected function loadMigrationsConditionally(array $fortresses): void
    {
        if (! (config('guardian.migrations') ?? true)) {
            return;
        }

        // Undoing them, all of them: one of a feature turned off since it ran must still be found. Not on
        // migrating, which would add the columns of features nobody uses.
        $undoing = $this->app->runningConsoleCommand('migrate:rollback', 'migrate:reset', 'migrate:status');
        $migrations = [];

        foreach ($fortresses as $fortress) {
            foreach ($fortress->getMigrations() as $path => $isUsed) {
                if ($isUsed || $undoing) {
                    $migrations[$path] = $path;
                }
            }
        }

        if ($migrations !== []) {
            $this->loadMigrationsFrom(array_values($migrations));
        }
    }

    /**
     * Registered globally: queued e-mails render their links in a queue worker.
     */
    protected function registerNotificationUrlsConditionally(array $fortresses): void
    {
        $fortresses = collect($fortresses);

        if (ResetPassword::$createUrlCallback === null
            && $fortresses->some(fn ($fortress) => $fortress->getResetPasswordFeature()->hasFeature())) {
            ResetPassword::createUrlUsing(fn (mixed $notifiable, string $token) => static::fortressLinkingTo(
                $notifiable,
                fn (Fortress $fortress) => $fortress->getResetPasswordFeature()->hasFeature(),
            )->getResetPasswordUrl($token, $notifiable));
        }

        if (VerifyEmail::$createUrlCallback === null
            && $fortresses->some(fn ($fortress) => $fortress->getEmailVerificationVerifyFeature()->hasFeature())) {
            VerifyEmail::createUrlUsing(fn (mixed $notifiable) => static::fortressLinkingTo(
                $notifiable,
                fn (Fortress $fortress) => $fortress->getEmailVerificationVerifyFeature()->hasFeature(),
            )->getVerifyEmailUrl($notifiable));
        }
    }

    /**
     * The e-mail may be sent from a fortress without the page, such as Laravel's own e-mail to a new user:
     * the link goes to the first fortress with the page that lets the user in, or else to any with the page.
     */
    protected static function fortressLinkingTo(mixed $notifiable, Closure $hasPage): Fortress
    {
        $current = Guardian::getCurrentOrDefaultFortress();

        if ($hasPage($current)) {
            return $current;
        }

        $fortresses = array_filter(Guardian::getFortresses(), $hasPage);

        return Arr::first(
            $fortresses,
            fn (Fortress $fortress) => ! $notifiable instanceof Authenticatable || $fortress->canAccess($notifiable),
        ) ?? Arr::first($fortresses) ?? $current;
    }

    protected function carryCurrentFortressToQueuedJobs(): void
    {
        ContextFacade::dehydrating(function (Context $context) {
            if ($fortress = Guardian::getCurrentFortress()) {
                $context->addHidden('guardian.fortress', $fortress->getId());
            }
        });

        ContextFacade::hydrated(function (Context $context) {
            if ($id = $context->getHidden('guardian.fortress')) {
                // A job queued before its fortress was removed runs with the default.
                rescue(fn () => Guardian::setCurrentFortress(Guardian::getFortress($id)), report: false);
            }
        });
    }

    /**
     * Only once the schedule is made: resolving it on every request would cost each one for nothing.
     */
    protected function schedulePruningConditionally(array $fortresses): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) use ($fortresses) {
            if (Pruning::isScheduled() && $this->hasAnythingToPrune($fortresses)) {
                $schedule->command('guardian:prune')->daily();
            }
        });
    }

    protected function hasAnythingToPrune(array $fortresses): bool
    {
        return collect($fortresses)->some(fn (Fortress $fortress) => $fortress->hasAnythingToPrune());
    }

    /**
     * `php artisan about`: what each fortress has, to check the configuration without reading it.
     */
    protected function addAboutSection(array $fortresses): void
    {
        AboutCommand::add('Guardian', function () use ($fortresses) {
            $rows = [];

            foreach ($fortresses as $fortress) {
                $where = implode(', ', [...$fortress->getDomains(), '/'.ltrim($fortress->getPath(), '/')]);

                $rows["Fortress {$fortress->getId()}"] = implode(' · ', array_filter([
                    "guard {$fortress->getGuard()}",
                    $fortress->getFramework()->value,
                    $where,
                    $fortress->isDefault() ? 'default' : null,
                ]));

                if ($fortress->getPlugins() !== []) {
                    $rows["Fortress {$fortress->getId()} plugins"] = implode(', ', array_keys($fortress->getPlugins()));
                }

                $rows["Fortress {$fortress->getId()} features"] = collect($fortress->getFeatures())
                    ->filter(fn (Feature $feature) => $feature->hasFeature())
                    ->map(fn (Feature $feature) => Str::of(class_basename($feature))->beforeLast('Feature')->kebab()->toString())
                    ->implode(', ');

                // Recorded either way: without a plugin telling them, a changed password goes unnoticed.
                $rows["Fortress {$fortress->getId()} security events"] = $fortress->tellsUsers()
                    ? 'told to the users'
                    : '<fg=yellow;options=bold>recorded, nothing tells the users</>';
            }

            return [
                ...$rows,
                'Migrations' => (config('guardian.migrations') ?? true) ? 'loaded' : 'published',
                'Pruning' => Pruning::isScheduled() && $this->hasAnythingToPrune($fortresses) ? 'scheduled daily' : 'not scheduled',
            ];
        });
    }

    /**
     * The owner who resets or changes the password, after the account was paused, signs in again at once.
     */
    protected function clearAccountFailuresOnPasswordChangeConditionally(array $fortresses): void
    {
        if (collect($fortresses)->some(fn ($fortress) => $fortress->getLoginMaxAttemptsPerAccount() !== false)) {
            Event::listen(
                [PasswordReset::class, PasswordChanged::class],
                fn (PasswordReset|PasswordChanged $event) => $event->user instanceof Model && app(Login::class)->clearAccountFailures($event->user),
            );
        }
    }

    /**
     * Once the user is gone for good: a soft-deleted one may still be restored, so it only loses its secrets.
     */
    protected function forgetDeletedUsersConditionally(array $fortresses): void
    {
        if (! (config('guardian.forget_deleted_users') ?? true)) {
            return;
        }

        $models = collect($fortresses)
            ->map(function ($fortress) {
                try {
                    return $fortress->authModelClass();
                } catch (UnsupportedAuthGuardException) {
                    return null;
                }
            })
            ->filter(fn ($model) => is_string($model) && is_a($model, Model::class, true))
            ->unique();

        foreach ($models as $model) {
            // After the commit: Guardian's own connection, and what the plugins keep elsewhere, don't roll back with the user.
            $forget = fn (string $method) => fn (Model $user) => $user->getConnection()->afterCommit(fn () => app(UserData::class)->{$method}($user));

            if (! in_array(SoftDeletes::class, class_uses_recursive($model), true)) {
                $model::deleted($forget('forget'));

                continue;
            }

            $model::softDeleted($forget('forgetSecrets'));
            $model::forceDeleted($forget('forget'));
        }
    }
}
