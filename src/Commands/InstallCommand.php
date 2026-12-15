<?php

namespace Datalogix\Guardian\Commands;

use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Framework\FrameworkResolver;
use Datalogix\Guardian\Framework\Livewire\LivewireAdapter;
use Datalogix\Guardian\Guardian;
use Illuminate\Console\Command;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'guardian:install')]
class InstallCommand extends Command
{
    protected const PRESETS = [
        'product' => 'Anyone makes an account, and verifies the e-mail',
        'basic' => 'Accounts are made by someone else',
    ];

    protected const STACKS = [
        'livewire' => 'Livewire',
        'vue' => 'Inertia with Vue',
        'react' => 'Inertia with React',
    ];

    protected $description = 'Register a first fortress, in a service provider of the application';

    protected $signature = 'guardian:install
        {--preset= : What the fortress has: product (with registration and e-mail verification) or basic}
        {--stack= : Its front-end: livewire, vue or react (the last two with Inertia)}';

    public function handle(Filesystem $files, FrameworkResolver $frameworks): int
    {
        // A second default fortress would keep the application from booting.
        if (Guardian::getFortresses() !== []) {
            $this->components->error('A fortress is registered already: [php artisan about] lists them.');

            return static::FAILURE;
        }

        $path = $this->laravel->path('Providers/GuardianServiceProvider.php');

        if ($files->exists($path)) {
            $this->components->error("[{$path}] exists already: register the fortress there.");

            return static::FAILURE;
        }

        $preset = $this->chosen('preset', 'What should the fortress have?', static::PRESETS);
        $stack = $preset === null ? null : $this->chosen('stack', 'Which front-end does it use?', static::STACKS);

        if ($preset === null || $stack === null) {
            return static::FAILURE;
        }

        // Before writing anything: a fortress without its front-end would fail every Artisan command.
        if (($missing = $this->findMissing($stack, $frameworks)) !== null) {
            $this->components->error($missing);

            return static::FAILURE;
        }

        $files->ensureDirectoryExists(dirname($path));
        $files->put($path, $this->providerContents($files, $preset, $stack));
        $this->components->info("Fortress registered in [{$path}].");

        $provider = $this->laravel->getNamespace().'Providers\\GuardianServiceProvider';

        if (! ServiceProvider::addProviderToBootstrapFile($provider)) {
            $this->components->warn("Add [{$provider}] to the providers of the application: bootstrap/providers.php was not found.");
        }

        if ($stack !== 'livewire') {
            $this->call('vendor:publish', ['--tag' => ["guardian-inertia-{$stack}"]]);
        }

        $this->tellNextSteps($preset, $stack);

        return static::SUCCESS;
    }

    /**
     * The value of the option, or else the one answered: `null` for one that isn't a choice.
     *
     * @param  array<string, string>  $choices
     */
    protected function chosen(string $option, string $question, array $choices): ?string
    {
        $value = $this->option($option) ?? $this->choice($question, $choices, array_key_first($choices));

        if (! isset($choices[$value])) {
            $this->components->error("[{$value}] is not a {$option}: use ".implode(', ', array_keys($choices)).'.');

            return null;
        }

        return $value;
    }

    protected function findMissing(string $stack, FrameworkResolver $frameworks): ?string
    {
        $framework = $stack === 'livewire' ? Framework::Livewire : Framework::Inertia;

        if (! $frameworks->adapter($framework)->isInstalled()) {
            $package = $framework === Framework::Livewire ? 'livewire/livewire' : 'inertiajs/inertia-laravel';

            return "Run [composer require {$package}] first, then this command again.";
        }

        if ($framework === Framework::Inertia && ! class_exists($this->inertiaMiddleware())) {
            return 'Set Inertia up first (its root view, its client and [php artisan inertia:middleware]), then run this command again.';
        }

        return null;
    }

    protected function inertiaMiddleware(): string
    {
        return $this->laravel->getNamespace().'Http\\Middleware\\HandleInertiaRequests';
    }

    protected function providerContents(Filesystem $files, string $preset, string $stack): string
    {
        $usesInertia = $stack !== 'livewire';

        return strtr($files->get(__DIR__.'/../../resources/stubs/GuardianServiceProvider.stub'), [
            '{{ namespace }}' => $this->laravel->getNamespace().'Providers',
            '{{ middleware import }}' => $usesInertia ? "use {$this->inertiaMiddleware()};\n" : '',
            '{{ preset }}' => $preset,
            '{{ front-end }}' => $usesInertia ? '->inertia()->middleware([HandleInertiaRequests::class])' : '->livewire()',
        ]);
    }

    protected function tellNextSteps(string $preset, string $stack): void
    {
        $model = config('auth.providers.users.model');

        $steps = array_filter([
            $preset === 'product' && is_string($model) && ! is_a($model, MustVerifyEmail::class, true)
                ? "Implement MustVerifyEmail in [{$model}], or nobody is asked to verify the e-mail." : null,
            $stack === 'livewire' && ! LivewireAdapter::usesTallkit()
                ? 'Add the views of Guardian to your Tailwind build, or install datalogix/tallkit: the pages show unstyled until then.' : null,
            $stack !== 'livewire' ? 'Build your assets: npm run build.' : null,
            'Check the fortress with [php artisan about --only=guardian].',
        ]);

        $this->components->bulletList($steps);
    }
}
