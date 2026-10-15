<?php

namespace Datalogix\Guardian\Framework\Livewire\Pages;

use Datalogix\Guardian\Actions\UpdatePassword as UpdatePasswordAction;
use Datalogix\Guardian\Guardian;

class UpdatePassword extends Page
{
    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function submit()
    {
        return $this->forgettingSecrets(function () {
            $action = app(UpdatePasswordAction::class);
            $data = $this->validate($action::rules());

            $action($data);

            return app(Guardian::getPasswordUpdateFeature()->getResponse());
        }, 'current_password', 'password', 'password_confirmation');
    }

    protected function getViewData(): array
    {
        return [
            'requiresCurrentPassword' => ! UpdatePasswordAction::currentPasswordIsOptional(),
        ];
    }
}
