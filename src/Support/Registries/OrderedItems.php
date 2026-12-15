<?php

namespace Datalogix\Guardian\Support\Registries;

use Closure;
use LogicException;
use Throwable;

/**
 * A list kept in order by name, like the authentication steps: a new item goes last, one of the same name stays where
 * it is, unless `before` or `after` another moves it.
 *
 * @template T
 */
class OrderedItems
{
    /**
     * The names removed, so placing an item next to one still works, whatever order the calls come in.
     *
     * @var array<string, true>
     */
    protected array $removed = [];

    /**
     * `$unknownPositionException` is given the name and the position, for one the list never had.
     *
     * @param  array<string, T>  $items
     * @param  Closure(string, string): Throwable  $unknownPositionException
     */
    public function __construct(protected array $items, protected Closure $unknownPositionException) {}

    /**
     * @param  T  $item
     *
     * @throws LogicException When given both `$before` and `$after`, or placed next to itself.
     * @throws Throwable What `$unknownPositionException` gives, next to a name the list never had.
     */
    public function place(string $name, mixed $item, ?string $before = null, ?string $after = null): void
    {
        if ($before !== null && $after !== null) {
            throw new LogicException("[{$name}] goes before or after another, not both.");
        }

        $position = $before ?? $after;

        if ($position === null) {
            $this->items[$name] = $item;

            return;
        }

        if ($position === $name) {
            throw new LogicException("[{$name}] cannot be placed next to itself.");
        }

        if (! array_key_exists($position, $this->items) && ! isset($this->removed[$position])) {
            throw ($this->unknownPositionException)($name, $position);
        }

        unset($this->items[$name]);

        // Next to one that was removed: last, as nothing tells where it would go.
        if (! array_key_exists($position, $this->items)) {
            $this->items[$name] = $item;

            return;
        }

        $offset = array_search($position, array_keys($this->items), true) + ($before === null ? 1 : 0);

        $this->items = array_slice($this->items, 0, $offset, true) + [$name => $item] + array_slice($this->items, $offset, null, true);
    }

    public function remove(string $name): void
    {
        $this->removed[$name] = true;

        unset($this->items[$name]);
    }

    /**
     * @return array<string, T>
     */
    public function all(): array
    {
        return $this->items;
    }
}
