<?php

namespace Datalogix\Guardian\Concerns;

use BackedEnum;

trait HasLayouts
{
    protected ?string $layout = null;

    protected ?string $signedInLayout = null;

    protected array $layoutsForPage = [];

    public function layout(string|BackedEnum $layout): static
    {
        $this->layout = $this->layoutName($layout);

        return $this;
    }

    /**
     * For the pages of a signed-in user, those whose feature says so, like the layout of the application,
     * with its menu: signing in keeps the layout of `layout()`.
     */
    public function signedInLayout(string|BackedEnum $layout): static
    {
        $this->signedInLayout = $this->layoutName($layout);

        return $this;
    }

    public function getSignedInLayout(): ?string
    {
        return $this->signedInLayout;
    }

    public function layoutForPage(string $page, string|BackedEnum|null $layout = null): static
    {
        $this->layoutsForPage[$page] = $layout === null ? null : $this->layoutName($layout);

        return $this;
    }

    public function getLayout(): ?string
    {
        return $this->layout;
    }

    /**
     * `$signedIn` false for a page of a signed-in user shown while signing in, like a setup an authentication
     * step requires.
     */
    public function getLayoutForPage(string $page, bool $signedIn = true): ?string
    {
        $signedInLayout = $signedIn && $this->usesSignedInLayout($page) ? $this->signedInLayout : null;

        return $this->layoutsForPage[$page] ?? $signedInLayout ?? $this->getLayout();
    }

    public function hasLayouts(): bool
    {
        return $this->layout !== null || $this->signedInLayout !== null || array_filter($this->layoutsForPage) !== [];
    }

    public function usesSignedInLayout(string $page): bool
    {
        foreach ($this->getFeatures() as $feature) {
            if ($feature->getPageName() === $page) {
                return $feature->usesSignedInLayout();
            }
        }

        return false;
    }

    protected function layoutName(string|BackedEnum $layout): string
    {
        return $layout instanceof BackedEnum ? (string) $layout->value : $layout;
    }
}
