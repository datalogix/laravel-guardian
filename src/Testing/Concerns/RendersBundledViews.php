<?php

namespace Datalogix\Guardian\Testing\Concerns;

use Illuminate\Support\ServiceProvider;

/**
 * The bundled Livewire views in place of the bare fixtures, the set of `usesTallkit()`: a test needing the set that
 * isn't the one used, by whether tallkit is installed, is skipped. Used through `RendersBladeViews` or
 * `RendersTallkitViews`.
 */
trait RendersBundledViews
{
    use AssertsTranslatedPages;

    /**
     * A name, not `::class`: tallkit is optional.
     */
    protected const TALLKIT_PROVIDER = 'TALLKit\\TALLKitServiceProvider';

    /**
     * Called by Testbench once the application is made.
     */
    protected function setUpRendersBundledViews(): void
    {
        if (static::tallkitIsInstalled() !== $this->usesTallkit()) {
            $this->markTestSkipped($this->usesTallkit() ? 'datalogix/tallkit is not installed.' : 'datalogix/tallkit is installed: the bundled views are those of tallkit.');
        }
    }

    protected static function tallkitIsInstalled(): bool
    {
        return is_subclass_of(self::TALLKIT_PROVIDER, ServiceProvider::class);
    }

    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), ...($this->usesTallkit() && static::tallkitIsInstalled() ? [self::TALLKIT_PROVIDER] : [])];
    }

    protected function usesFixtureViews(): bool
    {
        return false;
    }
}
