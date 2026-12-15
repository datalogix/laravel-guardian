<?php

namespace Datalogix\Guardian\Testing\Concerns;

/**
 * For a test case of `Testing\TestCase` rendering the bundled Livewire views with tallkit: skipped without it. In
 * `tests/Pest.php`, `pest()->extend(TestCase::class)->use(RendersTallkitViews::class)->group('tallkit')->in('Tallkit')`,
 * the group letting a CI job without tallkit leave them out.
 */
trait RendersTallkitViews
{
    use RendersBundledViews;

    protected function usesTallkit(): ?bool
    {
        return true;
    }
}
