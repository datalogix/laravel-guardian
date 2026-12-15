<?php

namespace Datalogix\Guardian\Testing\Concerns;

/**
 * For a test case of `Testing\TestCase` rendering the bundled Livewire views in plain Blade, those used without
 * tallkit: skipped with it installed, as then the views of tallkit are. In `tests/Pest.php`,
 * `pest()->extend(TestCase::class)->use(RendersBladeViews::class)->in('Blade')`.
 */
trait RendersBladeViews
{
    use RendersBundledViews;

    protected function usesTallkit(): ?bool
    {
        return false;
    }
}
