<?php

namespace Datalogix\Guardian\Framework\Inertia;

use Datalogix\Guardian\Framework\FrameworkResolver;
use Illuminate\Support\ServiceProvider;

class InertiaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(InertiaAdapter::class);

        $this->callAfterResolving(
            FrameworkResolver::class,
            fn (FrameworkResolver $resolver) => $resolver->register($this->app->make(InertiaAdapter::class)),
        );
    }

    public function boot(): void
    {
        $pagesPath = $this->app->resourcePath('js/pages/'.InertiaAdapter::DEFAULT_FOLDER);
        // What the Vue and React pages share goes in with their components, where they import it from.
        $shared = [__DIR__.'/resources/js/shared' => $pagesPath.'/components'];

        $this->publishes([
            __DIR__.'/resources/js/vue' => $pagesPath,
            ...$shared,
        ], 'guardian-inertia-vue');

        $this->publishes([
            __DIR__.'/resources/js/react' => $pagesPath,
            ...$shared,
        ], 'guardian-inertia-react');
    }
}
