<?php

namespace Datalogix\Guardian\Framework\Livewire\Pages;

use Datalogix\Guardian\Actions\Login as LoginAction;
use Datalogix\Guardian\Contracts\Identifier;
use Datalogix\Guardian\Guardian;
use Livewire\Attributes\Locked;

class Login extends Page
{
    #[Locked]
    public Identifier $identifierKey;

    public string $login = '';

    public string $password = '';

    public bool $remember = false;

    public function mount()
    {
        $this->identifierKey = Guardian::getIdentifierKey();
    }

    public function submit()
    {
        return $this->forgettingSecrets(function () {
            $action = app(LoginAction::class);
            $data = $this->validate($action::rules());

            $result = $action($data, $this->remember);

            return Guardian::respondToAuthenticationFlow($result, Guardian::getLoginFeature()->getResponse());
        }, 'password');
    }
}
