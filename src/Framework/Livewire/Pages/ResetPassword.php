<?php

namespace Datalogix\Guardian\Framework\Livewire\Pages;

use Datalogix\Guardian\Actions\ResetPassword as ResetPasswordAction;
use Datalogix\Guardian\Contracts\IdentifierType;
use Datalogix\Guardian\Guardian;
use Illuminate\Contracts\Support\Responsable;
use Livewire\Attributes\Locked;

class ResetPassword extends Page
{
    #[Locked]
    public IdentifierType $identifierType;

    // From the link: the browser must not swap it.
    #[Locked]
    public string $token = '';

    public string $identifier = '';

    public string $password = '';

    public string $password_confirmation = '';

    protected function getTitle(): ?string
    {
        return __('Reset your password');
    }

    /**
     * @return void
     */
    public function mount(?string $token = null, ?string $identifier = null)
    {
        $this->identifierType = Guardian::getIdentifierType();
        $this->token = $token ?? request()->string('token')->toString();
        $this->identifier = $identifier ?? request()->string('identifier')->toString();
    }

    /**
     * @return Responsable
     */
    public function submit()
    {
        return $this->forgettingSecrets(function (): Responsable {
            $action = app(ResetPasswordAction::class);
            $data = $this->validate($action::rules(), [], $action::validationAttributes());

            $status = $action($data);

            return Guardian::getResetPasswordFeature()->makeResponse(['status' => $status]);
        }, 'password', 'password_confirmation');
    }
}
