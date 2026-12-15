<?php

namespace Datalogix\Guardian\Concerns;

use Closure;
use Illuminate\Support\Str;
use Stringable;

trait HasSlots
{
    /**
     * @var array<string, array<string, array{livewire: string|Closure|null, inertia: string|null}>>
     */
    protected array $slots = [];

    /**
     * Adds to a place of the pages: `{page}.top` above the title, `{page}.before` and `{page}.after` above and below
     * the content, all placed by the page itself (by each page view with Livewire, never by the layout), like
     * `login.after` under the form of logging in. `*` is every page, like `*.top`. With Livewire, a view, given the
     * page key as `$page`, or a closure returning HTML, given the page key; with Inertia, the name of a component
     * published to the `slots` folder of the pages, which reads the props of the page (`pageProps()` adds to them).
     * Adding one again under the same name replaces it, in its position.
     *
     * @param  string|(Closure(string): (string|Stringable))|null  $livewire
     */
    public function slot(string $place, string $name, string|Closure|null $livewire = null, ?string $inertia = null): static
    {
        $this->slots[$place][$name] = ['livewire' => $livewire, 'inertia' => $inertia];

        return $this;
    }

    public function withoutSlot(string $place, string $name): static
    {
        unset($this->slots[$place][$name]);

        return $this;
    }

    /**
     * The Livewire slots of `$place`, rendered by the `<x-guardian::slot>` component.
     *
     * @return array<int, string|Closure>
     */
    public function getLivewireSlots(string $place): array
    {
        $every = '*.'.Str::afterLast($place, '.');

        return array_values(array_filter([
            ...array_column($this->slots[$every] ?? [], 'livewire'),
            ...array_column($this->slots[$place] ?? [], 'livewire'),
        ]));
    }

    /**
     * Those of one page, by place.
     *
     * @return array<string, array<int, string>>
     */
    public function getInertiaSlots(string $page): array
    {
        $every = [];
        $own = [];

        foreach ($this->slots as $place => $contents) {
            $components = array_values(array_filter(array_column($contents, 'inertia')));

            if ($components === []) {
                continue;
            }

            if (str_starts_with($place, '*.')) {
                $every[$page.Str::after($place, '*')] = $components;
            } elseif (str_starts_with($place, "{$page}.")) {
                $own[$place] = $components;
            }
        }

        // Those of every page first, like with Livewire.
        foreach ($own as $place => $components) {
            $every[$place] = [...$every[$place] ?? [], ...$components];
        }

        return $every;
    }
}
