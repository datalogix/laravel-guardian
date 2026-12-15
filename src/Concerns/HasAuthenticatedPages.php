<?php

namespace Datalogix\Guardian\Concerns;

trait HasAuthenticatedPages
{
    /**
     * @var array<string, array{label: string, order: int, isDangerous: bool}>
     */
    protected array $authenticatedPages = [];

    /**
     * Lists the page of a feature in the menu of a logged-in user, while the feature is on. The label is
     * translated when shown; `order` places it among the others (those of the plugins mostly go by tens).
     */
    public function authenticatedPage(string $page, string $label, int $order = 100, bool $isDangerous = false): static
    {
        $this->authenticatedPages[$page] = ['label' => $label, 'order' => $order, 'isDangerous' => $isDangerous];

        return $this;
    }

    public function withoutAuthenticatedPage(string $page): static
    {
        unset($this->authenticatedPages[$page]);

        return $this;
    }

    public function isAuthenticatedPage(string $page): bool
    {
        return array_key_exists($page, $this->authenticatedPages);
    }

    /**
     * @return array<int, array{page: string, label: string, url: string, isDangerous: bool}>
     */
    public function getAuthenticatedPages(): array
    {
        $pages = $this->authenticatedPages;
        uasort($pages, fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        $shown = [];

        foreach ($pages as $page => $link) {
            $feature = $this->findFeatureByPage($page);

            if ($feature?->isEnabled()) {
                $shown[] = ['page' => $page, 'label' => __($link['label']), 'url' => $feature->getUrl(), 'isDangerous' => $link['isDangerous']];
            }
        }

        return $shown;
    }
}
