<?php

namespace Datalogix\Guardian\Framework\Livewire\Pages;

use Datalogix\Guardian\Actions\ResetPassword as ResetPasswordAction;
use Datalogix\Guardian\Contracts\Identifier;
use Datalogix\Guardian\Guardian;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

class ResetPassword extends Page
{
    #[Locked]
    public Identifier $identifierKey;

    #[Locked]
    public string $token = '';

    public string $login = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(?string $token = null, ?string $login = null)
    {
        $this->identifierKey = Guardian::getIdentifierKey();
        $this->token = $token ?? request()->string('token')->toString();
        $this->login = $login ?? request()->string('login')->toString();
    }

    public function submit()
    {
        return $this->forgettingSecrets(function () {
            $action = app(ResetPasswordAction::class);

            try {
                $data = $this->validate($action::rules());
            } catch (ValidationException $exception) {
                // The token comes with the link, not in a field: a link cut short has nowhere else to say so.
                if (! isset($exception->errors()['token'])) {
                    throw $exception;
                }

                $this->notifyFailure($exception);

                return null;
            }

            $status = $action($data);

            return app(Guardian::getResetPasswordFeature()->getResponse(), ['status' => $status]);
        }, 'password', 'password_confirmation');
    }
}
