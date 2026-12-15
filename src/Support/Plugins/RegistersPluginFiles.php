<?php

namespace Datalogix\Guardian\Support\Plugins;

use Datalogix\Guardian\Framework\Inertia\InertiaAdapter;
use Datalogix\Guardian\Framework\Livewire\LivewireAdapter;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\GuardianServiceProvider;
use Illuminate\Support\Str;

/**
 * For the service provider of a plugin: its config, migrations, pages and translations, published under the tags of
 * Guardian, so publishing those of Guardian publishes those of every plugin too.
 */
trait RegistersPluginFiles
{
    /**
     * In `register()`: what the package has of these, by the layout of Guardian's plugins under `$root`, its root.
     * The config `config/{$name}.php` is merged now and published under `{$name}-config`; once the provider boots,
     * the migrations of `database/migrations` are published (`publishMigrations()`) and loaded while rolling back
     * (`loadMigrationsForAllMigrationsCommands()`), the pages of `resources` registered (`registerPageFiles()`), and
     * the translations of `resources/lang` loaded and published under `{$name}-lang` (`registerTranslations()`).
     */
    protected function registerPluginFiles(string $name, string $root): void
    {
        if (is_file($config = $root."/config/{$name}.php")) {
            $this->mergeConfigFrom($config, $name);
            $this->publishes([$config => $this->app->configPath("{$name}.php")], "{$name}-config");
        }

        // Once booting: Guardian has registered its services and merged its config by then.
        $this->booting(function () use ($name, $root): void {
            if (is_dir($migrations = $root.'/database/migrations')) {
                $this->publishMigrations($migrations);
                $this->loadMigrationsForAllMigrationsCommands($migrations);
            }

            $this->registerPageFiles($root.'/resources');

            if (is_dir($lang = $root.'/resources/lang')) {
                $this->registerTranslations($lang, $name);
            }
        });
    }

    protected function publishMigrations(string $directory): void
    {
        $this->publishesMigrations([$directory => database_path('migrations')], 'guardian-migrations');
    }

    /**
     * Loaded while `migrate:rollback`, `migrate:reset` or `migrate:status` runs, so they are found even once no
     * fortress uses the plugin: the fortresses that do load them otherwise. Not when the application turned Guardian's
     * migrations off (`guardian.migrations`).
     *
     * @param  string|list<string>  $paths  The directory of the migrations, or their files.
     */
    protected function loadMigrationsForAllMigrationsCommands(string|array $paths): void
    {
        if (GuardianServiceProvider::loadsMigrations() && $this->runningCommand(GuardianServiceProvider::ALL_MIGRATIONS_COMMANDS)) {
            $this->loadMigrationsFrom($paths);
        }
    }

    /**
     * Those of `$resources` there are: the Livewire views of `views`, the Vue and React pages of `js/vue` and `js/react`
     * and the lines they translate, of `lines.json`. The views are in `views/tallkit` and `views/blade`, the one
     * `LivewireAdapter::usesTallkit()` picks (tallkit's when installed), and `views/shared` for both.
     */
    protected function registerPageFiles(string $resources): void
    {
        if (is_dir($resources.'/views')) {
            $views = LivewireAdapter::bundledViewPaths($resources.'/views');

            $this->loadViewsFrom($views, 'guardian');
            $this->publishes(
                array_fill_keys($views, $this->app->resourcePath('views/vendor/guardian')),
                'guardian-views',
            );
        }

        $pages = $this->app->resourcePath('js/pages/'.InertiaAdapter::DEFAULT_FOLDER);

        foreach (['vue', 'react'] as $stack) {
            if (is_dir($resources."/js/{$stack}")) {
                $this->publishes([$resources."/js/{$stack}" => $pages], "guardian-inertia-{$stack}");
            }
        }

        if (is_file($resources.'/lines.json')) {
            Guardian::registerPageLines($resources.'/lines.json');
        }
    }

    /**
     * The JSON translations of a plugin, published under the `{$name}-lang` tag to `lang/vendor/{$name}`, a folder of
     * its own, as the files of Guardian and of each plugin have the same names. Laravel merges the JSON paths in the
     * order they are registered, the last one winning, and the app's lang/{locale}.json after all of them. The
     * published files are registered once the app has booted, after the bundled files of every package: a plugin
     * translating a line of Guardian too would otherwise win over what the application published for Guardian.
     */
    protected function registerTranslations(string $directory, string $name): void
    {
        $this->loadJsonTranslationsFrom($directory);
        $this->app->booted(fn () => $this->loadJsonTranslationsFrom($this->app->langPath('vendor/'.$name)));
        $this->publishes([
            $directory => $this->app->langPath('vendor/'.$name),
        ], $name.'-lang');
    }

    /**
     * Unlike `runningConsoleCommand()`, which matches whole names and only as the first word: `*` is any part, and
     * the name may follow global options. Read from `$_SERVER['argv']`, so a command run by `Artisan::call()` is not
     * seen.
     *
     * @param  list<string>  $patterns  Command names, with `*` for any part.
     */
    protected function runningCommand(array $patterns): bool
    {
        $command = $this->app->runningInConsole() ? $this->commandName(array_slice($_SERVER['argv'] ?? [], 1)) : null;

        return $command !== null && Str::is($patterns, $command);
    }

    /**
     * The first word that is not an option, like `migrate` in `artisan --env=staging migrate` or `artisan -q migrate`.
     *
     * @param  array<int, mixed>  $words
     */
    protected function commandName(array $words): ?string
    {
        $words = array_values($words);

        foreach ($words as $index => $word) {
            // `--env staging`: the only global option of Artisan whose value may follow it.
            if (! is_string($word) || str_starts_with($word, '-') || ($words[$index - 1] ?? null) === '--env') {
                continue;
            }

            return $word;
        }

        return null;
    }
}
