<?php

namespace Datalogix\Guardian\Framework\Livewire\Pages;

use Datalogix\Guardian\Actions\Register as RegisterAction;
use Datalogix\Guardian\Contracts\IdentifierType;
use Datalogix\Guardian\Guardian;
use Livewire\Attributes\Locked;

class Register extends Page
{
    #[Locked]
    public IdentifierType $identifierType;

    public string $name = '';

    public string $email = '';

    public string $identifier = '';

    public string $password = '';

    public string $password_confirmation = '';

    /**
     * Those of `registrationField()`, by name.
     *
     * @var array<string, mixed>
     */
    public array $fields = [];

    protected function getTitle(): ?string
    {
        return __('Create an account');
    }

    protected function getViewData(): array
    {
        return ['asksEmail' => app(RegisterAction::class)::asksEmail()];
    }

    /**
     * @return void
     */
    public function mount()
    {
        $this->identifierType = Guardian::getIdentifierType();
        $this->fields = array_fill_keys(array_keys(Guardian::getRegistrationFields()), null);
    }

    /**
     * @return mixed
     */
    public function submit()
    {
        return $this->forgettingSecrets(function () {
            $action = app(RegisterAction::class);
            $data = $this->validate($action::rules(), [], $action::validationAttributes());

            $result = $action($data);

            return $result->toResponse(Guardian::getRegisterFeature()->getResponse());
        }, 'password', 'password_confirmation');
    }
}
