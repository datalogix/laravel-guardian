<?php

namespace Datalogix\Guardian\Concerns;

use Closure;

trait HasPageProps
{
    /**
     * @var array<string, array<string, Closure>>
     */
    protected array $pageProps = [];

    /**
     * Data for a page: the variables of its Livewire view and layout, or the props of its Inertia page.
     * Called on each render; it wins over the data of the page itself, so it can change it too. `*` is every page,
     * before the props of each one. Adding one again under the same name replaces it, in its position.
     *
     * @param  Closure(string, static): array<string, mixed>  $props
     */
    public function pageProps(string $page, string $name, Closure $props): static
    {
        $this->pageProps[$page][$name] = $props;

        return $this;
    }

    public function withoutPageProps(string $page, string $name): static
    {
        unset($this->pageProps[$page][$name]);

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getPageProps(string $page): array
    {
        $props = [];

        foreach ([...array_values($this->pageProps['*'] ?? []), ...array_values($this->pageProps[$page] ?? [])] as $callback) {
            $props = [...$props, ...$callback($page, $this)];
        }

        return $props;
    }
}
