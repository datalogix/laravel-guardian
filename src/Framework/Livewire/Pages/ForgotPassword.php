<?php

namespace Datalogix\Guardian\Framework\Livewire\Pages;

use Datalogix\Guardian\Actions\ForgotPassword as ForgotPasswordAction;
use Datalogix\Guardian\Contracts\IdentifierType;
use Datalogix\Guardian\Guardian;
use Illuminate\Contracts\Support\Responsable;
use Livewire\Attributes\Locked;

class ForgotPassword extends Page
{
    #[Locked]
    public IdentifierType $identifierType;

    public string $identifier = '';

    protected function getTitle(): ?string
    {
        return __('Forgot your password?');
    }

    /**
     * @return void
     */
    public function mount()
    {
        $this->identifierType = Guardian::getIdentifierType();
    }

    /**
     * @return Responsable
     */
    public function submit()
    {
        $action = app(ForgotPasswordAction::class);
        $data = $this->validate($action::rules(), [], $action::validationAttributes());

        $status = $action($data);

        return Guardian::getForgotPasswordFeature()->makeResponse(['status' => $status]);
    }
}
