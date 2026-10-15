<?php

namespace Datalogix\Guardian\Concerns;

use Closure;
use Illuminate\Support\Str;

trait HasSlots
{
    /**
     * @var array<string, array<int, array{livewire: string|Closure|null, inertia: string|null}>>
     */
    protected array $slots = [];

    /**
     * Adds to a place of the pages, rendered by the layout: `{page}.top` above the title, `{page}.before`
     * and `{page}.after` above and below the content, like `login.after` under the form of signing in.
     * `*` is every page, like `*.top`. With Livewire, a view or a closure returning HTML, given the page;
     * with Inertia, the name of a component published to the `slots` folder of the pages, which reads the
     * props of the page (`pageProps()` adds to them).
     */
    public function slot(string $name, string|Closure|null $livewire = null, ?string $inertia = null): static
    {
        $this->slots[$name][] = ['livewire' => $livewire, 'inertia' => $inertia];

        return $this;
    }

    /**
     * @return array<int, string|Closure>
     */
    public function getLivewireSlot(string $name): array
    {
        $place = Str::after($name, '.');

        return array_values(array_filter(array_column([...$this->slots["*.{$place}"] ?? [], ...$this->slots[$name] ?? []], 'livewire')));
    }

    /**
     * Those of one page, by name.
     *
     * @return array<string, array<int, string>>
     */
    public function getInertiaSlots(string $page): array
    {
        $every = [];
        $own = [];

        foreach ($this->slots as $name => $contents) {
            $components = array_values(array_filter(array_column($contents, 'inertia')));

            if ($components === []) {
                continue;
            }

            if (str_starts_with($name, '*.')) {
                $every[$page.Str::after($name, '*')] = $components;
            } elseif (str_starts_with($name, "{$page}.")) {
                $own[$name] = $components;
            }
        }

        // Those of every page first, like with Livewire.
        foreach ($own as $name => $components) {
            $every[$name] = [...$every[$name] ?? [], ...$components];
        }

        return $every;
    }
}
