<?php

namespace Datalogix\Guardian\Framework\Livewire\Pages;

use Datalogix\Guardian\Actions\Login as LoginAction;
use Datalogix\Guardian\Contracts\IdentifierType;
use Datalogix\Guardian\Guardian;
use Livewire\Attributes\Locked;

class Login extends Page
{
    #[Locked]
    public IdentifierType $identifierType;

    public string $identifier = '';

    public string $password = '';

    public bool $remember = false;

    protected function getTitle(): ?string
    {
        return __('Log in');
    }

    /**
     * @return void
     */
    public function mount()
    {
        $this->identifierType = Guardian::getIdentifierType();
    }

    /**
     * @return mixed
     */
    public function submit()
    {
        return $this->forgettingSecrets(function () {
            $action = app(LoginAction::class);
            $data = $this->validate($action::rules(), [], $action::validationAttributes());

            $result = $action($data, $this->remember);

            return $result->toResponse(Guardian::getLoginFeature()->getResponse());
        }, 'password');
    }
}
