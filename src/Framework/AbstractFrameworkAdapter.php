<?php

namespace Datalogix\Guardian\Framework;

use Datalogix\Guardian\Exceptions\FrameworkConfigurationException;
use Datalogix\Guardian\Features\Feature;
use Datalogix\Guardian\Fortress;
use Illuminate\Routing\Route;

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
     * @return array<string, class-string>
     */
    abstract protected function bundledPages(): array;

    public function isInstalled(): bool
    {
        return class_exists($this->requiredClass());
    }

    public function pageAction(string $page): string
    {
        if (! $this->isInstalled()) {
            throw FrameworkConfigurationException::missingDependency($this->framework(), $this->package());
        }

        return $this->addedPages[$page] ?? $this->bundledPages()[$page] ?? throw FrameworkConfigurationException::unknownPage($this->framework(), $page);
    }

    /**
     * The key a page class is registered under, like `login` for a subclass of the login page an application registers.
     */
    public function findPageFor(string $class): ?string
    {
        $page = array_search($class, [...$this->bundledPages(), ...$this->addedPages], true);

        return is_string($page) ? $page : null;
    }

    public function addPages(array $pages): static
    {
        $this->addedPages = [...$this->addedPages, ...$pages];

        return $this;
    }

    public function registerPageRoutes(Feature $feature, Route $pageRoute, array|string $middleware): void {}

    public function prepareFortress(Fortress $fortress): void {}

    public function validateFortress(Fortress $fortress): void {}

    public function redirect(string $url, bool $intended = false, bool $navigate = true): mixed
    {
        return $intended
            ? redirect()->intended($url)
            : redirect()->to($url);
    }

    public function flashStatus(string $message, ?string $type = null, array $replace = []): void
    {
        session()->flash('status', __($message, $replace));
        session()->flash('status_type', $type);
    }
}
