<?php

namespace Datalogix\Guardian\Concerns;

use Datalogix\Guardian\Exceptions\FortressIdConfigurationException;

/**
 * A preset gives its id and path only while the fortress has none, so `id()` and `path()` win before or after it.
 */
trait HasPresets
{
    /**
     * @throws FortressIdConfigurationException When `$id` is refused by `id()`.
     */
    public function basic(?string $id = null): static
    {
        $this->usePresetId($id, 'default');

        return $this
            ->login()
            ->logout()
            ->passwordReset()
            ->passwordConfirmation();
    }

    /**
     * @throws FortressIdConfigurationException When `$id` is refused by `id()`.
     */
    public function admin(?string $id = null): static
    {
        $this->usePresetId($id, 'admin');
        $this->path ??= 'admin';

        return $this->basic();
    }

    /**
     * @throws FortressIdConfigurationException When `$id` is refused by `id()`.
     */
    public function product(?string $id = null): static
    {
        $this->usePresetId($id, 'product');

        return $this->basic()
            ->registration()
            ->emailVerification();
    }

    /**
     * One given to the preset is set like `id()`; otherwise the preset's only while there is none.
     */
    protected function usePresetId(?string $id, string $presetId): void
    {
        if ($id !== null) {
            $this->id($id);
        }

        $this->id ??= $presetId;
    }
}
