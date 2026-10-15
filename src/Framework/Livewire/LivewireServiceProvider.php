<?php

namespace Datalogix\Guardian\Framework\Livewire;

use Datalogix\Guardian\Framework\FrameworkResolver;
use Datalogix\Guardian\Framework\Livewire\Commands\CacheComponentsCommand;
use Datalogix\Guardian\Framework\Livewire\Commands\ClearCachedComponentsCommand;
use Datalogix\Guardian\Http\Middleware\Authenticate;
use Datalogix\Guardian\Http\Middleware\AuthenticateSession;
use Datalogix\Guardian\Http\Middleware\DispatchServingGuardianEvent;
use Datalogix\Guardian\Http\Middleware\SetUpFortress;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class LivewireServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/livewire.php', 'guardian.livewire');

        $this->app->singleton(LivewireAdapter::class);

        $this->callAfterResolving(
            FrameworkResolver::class,
            fn (FrameworkResolver $resolver) => $resolver->register($this->app->make(LivewireAdapter::class)),
        );
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/resources/views', 'guardian');

        $this->publishes([
            __DIR__.'/resources/views' => $this->app->resourcePath('views/vendor/guardian'),
        ], 'guardian-views');

        if ($this->app->runningInConsole()) {
            $this->commands([
                CacheComponentsCommand::class,
                ClearCachedComponentsCommand::class,
            ]);

            $this->optimizes(
                optimize: 'guardian:cache-components',
                clear: 'guardian:clear-cached-components',
                key: 'guardian-components',
            );
        }

        if ($this->app->make(LivewireAdapter::class)->isInstalled()) {
            // So a page opened before the session was signed out elsewhere cannot keep acting.
            Livewire::addPersistentMiddleware([
                Authenticate::class,
                AuthenticateSession::class,
                DispatchServingGuardianEvent::class,
                SetUpFortress::class,
            ]);
        }
    }
}
