<?php

namespace Datalogix\Guardian\Concerns;

use Closure;
use Datalogix\Guardian\Fortress;

trait HasPageProps
{
    /**
     * @var array<string, array<int, Closure>>|null
     */
    protected ?array $pageProps = null;

    /**
     * @return array<string, array<int, Closure>>
     */
    protected function corePageProps(): array
    {
        return [];
    }

    /**
     * Data for a page: the variables of its Livewire view and layout, or the props of its Inertia page.
     * Called with the fortress and the page on each render; it wins over the data of the page itself, so it
     * can change it too. `*` is every page, before the props of each one.
     *
     * @param  Closure(Fortress, string): array<string, mixed>  $props
     */
    public function pageProps(string $page, Closure $props): static
    {
        $this->pageProps ??= $this->corePageProps();
        $this->pageProps[$page][] = $props;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getPageProps(string $page): array
    {
        $props = [];

        $this->pageProps ??= $this->corePageProps();

        foreach ([...$this->pageProps['*'] ?? [], ...$this->pageProps[$page] ?? []] as $callback) {
            $props = [...$props, ...$callback($this, $page)];
        }

        return $props;
    }
}
