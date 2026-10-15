<?php

namespace Datalogix\Guardian\Framework;

use Datalogix\Guardian\Exceptions\FrameworkConfigurationException;
use Datalogix\Guardian\Features\Feature;
use Datalogix\Guardian\Fortress;
use InvalidArgumentException;

abstract class AbstractFrameworkAdapter implements FrameworkAdapter
{
    /**
     * Added by plugins and applications: they win over the bundled ones of the same name.
     *
     * @var array<string, class-string>
     */
    protected array $addedPages = [];

    abstract protected function requiredClass(): string;

    /**
     * @return array<string, string>
     */
    abstract protected function pages(): array;

    public function isInstalled(): bool
    {
        return class_exists($this->requiredClass());
    }

    public function pageAction(string $page): string
    {
        if (! $this->isInstalled()) {
            throw FrameworkConfigurationException::dependencyMissing($this->framework()->value, $this->package());
        }

        return $this->addedPages[$page] ?? $this->pages()[$page] ?? throw new InvalidArgumentException("Unknown component [{$page}].");
    }

    public function addPages(array $pages): static
    {
        $this->addedPages = [...$this->addedPages, ...$pages];

        return $this;
    }

    public function registerPageRoutes(Feature $feature, array|string $middleware): void {}

    public function registerFortress(Fortress $fortress): void {}

    public function validateFortress(Fortress $fortress): void {}

    public function redirect(string $path, bool $intended = false, bool $navigate = true): mixed
    {
        return $intended
            ? redirect()->intended($path)
            : redirect()->to($path);
    }

    public function notify(string $message, ?string $type = null, array $replace = []): void
    {
        session()->flash('status', __($message, $replace));
        session()->flash('status_type', $type);
    }
}
