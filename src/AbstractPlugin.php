<?php

namespace Datalogix\Guardian;

use BackedEnum;
use Closure;
use Datalogix\Guardian\Contracts\Plugin;
use Datalogix\Guardian\Exceptions\PluginConfigurationException;
use Datalogix\Guardian\Features\Feature;
use ReflectionClass;
use ReflectionMethod;
use ReflectionParameter;

/**
 * What a plugin extends: a subclass implements `getId()`, adds what it brings to the fortress in `setUp()`, takes its
 * options in a `configure()` of its own, and throws in `validate()` on a configuration that cannot work.
 */
abstract class AbstractPlugin implements Plugin
{
    /**
     * The one it was added to, set by `register()`.
     */
    protected Fortress $fortress;

    /**
     * The arguments of `make()` the constructor doesn't take, given to `configure()` by `register()`, once the
     * fortress has what the plugin adds.
     *
     * @var array<string, mixed>
     */
    protected array $options = [];

    /**
     * The arguments go by name: those of the constructor to it, through the container, so it may also ask for
     * services, and the others to `configure()` once the plugin is added to a fortress.
     *
     * @throws PluginConfigurationException When an argument is given by position, or neither the constructor nor `configure()` takes it.
     */
    public static function make(mixed ...$arguments): static
    {
        // The container would drop them without a word.
        if (array_filter(array_keys($arguments), is_int(...)) !== []) {
            throw PluginConfigurationException::positionalArguments(static::class);
        }

        $constructorArguments = array_intersect_key($arguments, array_flip(static::parameterNames('__construct')));
        $options = array_diff_key($arguments, $constructorArguments);
        $configureParameters = static::parameterNames('configure');

        if ($options !== [] && $configureParameters !== null && ($unknown = array_diff(array_keys($options), $configureParameters)) !== []) {
            throw PluginConfigurationException::unknownOptions(static::class, array_values($unknown));
        }

        $plugin = app(static::class, $constructorArguments);
        $plugin->options = $options;

        return $plugin;
    }

    /**
     * The names of the parameters of a method of the plugin: none when it has no such method, and `null` when it takes
     * any name (variadic).
     *
     * @return list<string>|null
     */
    protected static function parameterNames(string $method): ?array
    {
        $reflection = new ReflectionClass(static::class);

        if (! $reflection->hasMethod($method)) {
            return [];
        }

        $parameters = (new ReflectionMethod(static::class, $method))->getParameters();

        foreach ($parameters as $parameter) {
            if ($parameter->isVariadic()) {
                return null;
            }
        }

        return array_map(fn (ReflectionParameter $parameter): string => $parameter->getName(), $parameters);
    }

    /**
     * The plugin of the current fortress, or of the default one outside its routes.
     *
     * @throws PluginConfigurationException When the fortress has no such plugin.
     */
    public static function get(): static
    {
        return Guardian::getCurrentOrDefaultFortress()->getPlugin(static::class);
    }

    /**
     * @throws PluginConfigurationException When the fortress has no such plugin.
     */
    public static function for(Fortress $fortress): static
    {
        return $fortress->getPlugin(static::class);
    }

    /**
     * The plugin of the fortress, or `null` when it has none.
     */
    public static function tryFor(Fortress $fortress): ?static
    {
        return $fortress->hasPlugin(static::class) ? static::for($fortress) : null;
    }

    /**
     * Whether the fortress has the plugin and it is on (`isEnabled()`).
     */
    public static function enabledFor(Fortress $fortress): bool
    {
        return static::tryFor($fortress)?->isEnabled() ?? false;
    }

    /**
     * Whether it is on in any fortress registered: a listener that only some fortresses need is added once the
     * application booted, when this is true.
     */
    public static function enabledAnywhere(): bool
    {
        return array_filter(Guardian::getFortresses(), static::enabledFor(...)) !== [];
    }

    /**
     * Whether what the plugin does is on in its fortress, like the page it is about: on by default.
     */
    public function isEnabled(): bool
    {
        return true;
    }

    /**
     * Keeps the fortress, adds what the plugin brings (`setUp()`), and then applies the options of `make()`.
     */
    public function register(Fortress $fortress): void
    {
        $this->fortress = $fortress;

        $this->setUp($fortress);

        // Declared by each plugin, with its own options: `make()` checked it takes them.
        if ($this->options !== []) {
            (new ReflectionMethod($this, 'configure'))->invokeArgs($this, $this->options);
        }
    }

    /**
     * What the plugin adds to the fortress, before the options of `make()` are applied: its features, their
     * defaults, and what reads the options later, in closures.
     */
    protected function setUp(Fortress $fortress): void {}

    public function validate(Fortress $fortress): void {}

    /**
     * Only once the plugin was added to a fortress.
     */
    public function getFortress(): Fortress
    {
        return $this->fortress;
    }

    /**
     * For the options of a page in `configure()`: `$enabled` turns it on or off (`false` wins over `$routeAction`),
     * and any other option turns it on too; with nothing given, it stays as it is.
     *
     * @param  string|Closure|array<int, string>|false|null  $routeAction
     * @param  list<string>|null  $aliases
     */
    protected function configureFeature(
        Feature $feature,
        ?bool $enabled = null,
        string|Closure|array|false|null $routeAction = null,
        ?string $routeSlug = null,
        ?string $routeName = null,
        string|Closure|null $response = null,
        int|false|null $maxAttempts = null,
        BackedEnum|string|null $layout = null,
        ?array $aliases = null,
    ): void {
        $options = [$routeAction, $routeSlug, $routeName, $response, $maxAttempts, $layout, $aliases];

        if ($enabled === null && array_filter($options, fn (mixed $option): bool => $option !== null) === []) {
            return;
        }

        $feature->configure($enabled === false ? false : $routeAction, $routeSlug, $routeName, $response, $maxAttempts, $layout, $aliases);
    }
}
