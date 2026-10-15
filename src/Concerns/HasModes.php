<?php

namespace Datalogix\Guardian\Concerns;

use Datalogix\Guardian\Http\Middleware\DispatchServingGuardianEvent;

trait HasModes
{
    public function basic(?string $id = null): static
    {
        $id === null ? $this->presetId('default') : $this->id($id);

        return $this
            // Lazy: id() may still change after the preset.
            ->defaultUnlessChosen(fn () => $this->getId() === 'default')
            ->login()
            ->logout()
            ->passwordReset()
            ->passwordConfirmation()
            ->middleware([DispatchServingGuardianEvent::class]);
    }

    public function admin(?string $id = null): static
    {
        $id === null ? $this->presetId('admin') : $this->id($id);

        return $this->basic()->pathUnlessChosen('admin');
    }

    public function product(?string $id = null): static
    {
        $id === null ? $this->presetId('product') : $this->id($id);

        return $this->basic()
            ->signUp()
            ->emailVerification();
    }
}
