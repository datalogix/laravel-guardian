<?php

namespace Datalogix\Guardian\Concerns;

use BackedEnum;

trait HasLayouts
{
    protected ?string $layout = null;

    protected ?string $authenticatedLayout = null;

    /**
     * @var array<string, string>
     */
    protected array $layoutsForPage = [];

    /**
     * `null` keeps the one set before; `withoutLayout()` removes it.
     */
    public function layout(string|BackedEnum|null $layout): static
    {
        $this->layout = $layout === null ? $this->layout : $this->layoutName($layout);

        return $this;
    }

    public function withoutLayout(): static
    {
        $this->layout = null;

        return $this;
    }

    /**
     * For the pages of a logged-in user whose feature says so (`usesAuthenticatedLayout()`), like the layout of the
     * application, with its menu. Shown during login, such a page keeps its `layoutForPage()` or `layout()`. `null`
     * keeps the one set before; `withoutAuthenticatedLayout()` removes it.
     */
    public function authenticatedLayout(string|BackedEnum|null $layout): static
    {
        $this->authenticatedLayout = $layout === null ? $this->authenticatedLayout : $this->layoutName($layout);

        return $this;
    }

    public function withoutAuthenticatedLayout(): static
    {
        $this->authenticatedLayout = null;

        return $this;
    }

    public function layoutForPage(string $page, string|BackedEnum $layout): static
    {
        $this->layoutsForPage[$page] = $this->layoutName($layout);

        return $this;
    }

    public function withoutLayoutForPage(string $page): static
    {
        unset($this->layoutsForPage[$page]);

        return $this;
    }

    public function getLayout(): ?string
    {
        return $this->layout;
    }

    /**
     * `$isAuthenticated` false for a page of a logged-in user shown while logging in, like a setup an authentication
     * step requires.
     */
    public function getLayoutForPage(string $page, bool $isAuthenticated = true): ?string
    {
        $authenticatedLayout = $isAuthenticated && $this->usesAuthenticatedLayout($page) ? $this->authenticatedLayout : null;

        return $this->layoutsForPage[$page] ?? $authenticatedLayout ?? $this->getLayout();
    }

    public function hasLayouts(): bool
    {
        return $this->layout !== null || $this->authenticatedLayout !== null || $this->layoutsForPage !== [];
    }

    public function usesAuthenticatedLayout(string $page): bool
    {
        return $this->findFeatureByPage($page)?->usesAuthenticatedLayout() ?? false;
    }

    protected function layoutName(string|BackedEnum $layout): string
    {
        return $layout instanceof BackedEnum ? (string) $layout->value : $layout;
    }
}
