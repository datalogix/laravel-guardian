<?php

namespace Datalogix\Guardian\Framework\Livewire;

use Datalogix\Guardian\Framework\FrameworkResolver;
use Datalogix\Guardian\Http\Middleware\Authenticate;
use Datalogix\Guardian\Http\Middleware\AuthenticateSession;
use Datalogix\Guardian\Http\Middleware\EnsureAuthenticatedRequirements;
use Datalogix\Guardian\Http\Middleware\SetUpFortress;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class LivewireServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LivewireAdapter::class);

        $this->callAfterResolving(
            FrameworkResolver::class,
            fn (FrameworkResolver $resolver) => $resolver->register($this->app->make(LivewireAdapter::class)),
        );
    }

    public function boot(): void
    {
        $views = LivewireAdapter::bundledViewPaths(__DIR__.'/resources/views');

        $this->loadViewsFrom($views, 'guardian');

        $this->publishes(
            array_fill_keys($views, $this->app->resourcePath('views/vendor/guardian')),
            'guardian-views',
        );

        if ($this->app->make(LivewireAdapter::class)->isInstalled()) {
            // So a page opened before the session was logged out elsewhere, or before a requirement came up, like
            // new terms to accept, cannot keep acting. SetUpFortress too, as `/livewire/update` is no route of a
            // fortress: without it an action would run on the default one, not booted.
            Livewire::addPersistentMiddleware([
                Authenticate::class,
                AuthenticateSession::class,
                EnsureAuthenticatedRequirements::class,
                SetUpFortress::class,
            ]);
        }
    }
}
