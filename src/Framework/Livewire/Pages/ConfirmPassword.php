<?php

namespace Datalogix\Guardian\Framework\Livewire\Pages;

use Datalogix\Guardian\Actions\ConfirmPassword as ConfirmPasswordAction;
use Datalogix\Guardian\Guardian;
use Illuminate\Contracts\Support\Responsable;

class ConfirmPassword extends Page
{
    public string $password = '';

    protected function getTitle(): ?string
    {
        return __('Confirm your password');
    }

    /**
     * @return Responsable
     */
    public function submit()
    {
        return $this->forgettingSecrets(function (): Responsable {
            $action = app(ConfirmPasswordAction::class);
            $data = $this->validate($action::rules());

            $action($data);

            return Guardian::getConfirmPasswordFeature()->makeResponse();
        }, 'password');
    }
}
