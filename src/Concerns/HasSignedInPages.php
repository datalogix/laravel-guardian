<?php

namespace Datalogix\Guardian\Concerns;

trait HasSignedInPages
{
    /**
     * The pages of a signed-in user, for a menu, by page name: their label, where they go in the list, and
     * whether they are dangerous.
     *
     * @var array<string, array{label: string, order: int, danger: bool}>|null
     */
    protected ?array $signedInPages = null;

    /**
     * @return array<string, array{label: string, order: int, danger: bool}>
     */
    protected function coreSignedInPages(): array
    {
        return [
            'update-password' => ['label' => 'Update password', 'order' => 10, 'danger' => false],
        ];
    }

    /**
     * Lists the page of a feature in the menu of a signed-in user, while the feature is on. The label is
     * translated when shown; `order` places it among the others (the core ones go by tens).
     */
    public function signedInPage(string $page, string $label, int $order = 100, bool $danger = false): static
    {
        $this->signedInPages ??= $this->coreSignedInPages();
        $this->signedInPages[$page] = ['label' => $label, 'order' => $order, 'danger' => $danger];

        return $this;
    }

    public function withoutSignedInPage(string $page): static
    {
        $this->signedInPages ??= $this->coreSignedInPages();

        unset($this->signedInPages[$page]);

        return $this;
    }

    public function isSignedInPage(string $page): bool
    {
        return array_key_exists($page, $this->signedInPages ??= $this->coreSignedInPages());
    }

    /**
     * @return array<int, array{page: string, label: string, url: string, danger: bool}>
     */
    public function getSignedInPages(): array
    {
        $features = [];

        foreach ($this->getFeatures() as $feature) {
            $features[$feature->getPageName()] = $feature;
        }

        $pages = $this->signedInPages ??= $this->coreSignedInPages();
        uasort($pages, fn (array $a, array $b) => $a['order'] <=> $b['order']);

        $shown = [];

        foreach ($pages as $page => $link) {
            $feature = $features[$page] ?? null;

            if ($feature?->hasFeature()) {
                $shown[] = ['page' => $page, 'label' => __($link['label']), 'url' => $feature->getUrl(), 'danger' => $link['danger']];
            }
        }

        return $shown;
    }
}
