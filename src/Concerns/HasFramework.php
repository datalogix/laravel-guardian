<?php

namespace Datalogix\Guardian\Concerns;

use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Exceptions\FrameworkConfigurationException;
use Datalogix\Guardian\Framework\FrameworkAdapter;
use Datalogix\Guardian\Framework\FrameworkResolver;

trait HasFramework
{
    protected Framework $framework;

    /**
     * @var array<string, mixed>
     */
    protected array $frameworkOptions = [];

    /**
     * Called again, keeps the options given before, adding `$pages` to them; `livewire()` starts over.
     *
     * @param  string|null  $folder  Of the components, `Guardian` by default.
     * @param  array<string, string>  $pages  The component of each page key, like `['login' => 'Admin/Login']`.
     */
    public function inertia(?string $folder = null, array $pages = []): static
    {
        return $this->setFramework(Framework::Inertia, ['folder' => $folder, 'pages' => $pages]);
    }

    /**
     * Called again, keeps the views given before; `inertia()` starts over.
     *
     * @param  string|null  $views  A folder of views, like `admin.auth`: a page missing from it keeps the bundled one.
     */
    public function livewire(?string $views = null): static
    {
        return $this->setFramework(Framework::Livewire, ['views' => $views]);
    }

    /**
     * @param  array<string, mixed>  $options
     */
    protected function setFramework(Framework $framework, array $options = []): static
    {
        // The same front-end again keeps what was given before, so presets and later calls compose.
        $current = isset($this->framework) && $this->framework === $framework ? $this->frameworkOptions : [];
        $options = array_filter($options, fn (mixed $option): bool => $option !== null && $option !== []);

        if (is_array($current['pages'] ?? null) && is_array($options['pages'] ?? null)) {
            $options['pages'] = [...$current['pages'], ...$options['pages']];
        }

        $this->framework = $framework;
        $this->frameworkOptions = [...$current, ...$options];

        return $this;
    }

    public function getFrameworkOption(string $key, mixed $default = null): mixed
    {
        return $this->frameworkOptions[$key] ?? $default;
    }

    /**
     * @throws FrameworkConfigurationException When `guardian.framework` is not a front-end.
     */
    public function getFramework(): Framework
    {
        if (isset($this->framework)) {
            return $this->framework;
        }

        return $this->framework = app(FrameworkResolver::class)->configuredFramework();
    }

    public function getFrameworkAdapter(): FrameworkAdapter
    {
        return app(FrameworkResolver::class)->adapter($this->getFramework());
    }
}
