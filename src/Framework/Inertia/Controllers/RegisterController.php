<?php

namespace Datalogix\Guardian\Framework\Inertia\Controllers;

use Datalogix\Guardian\Actions\Register as RegisterAction;
use Datalogix\Guardian\Guardian;
use Illuminate\Http\Request;

class RegisterController extends PageController
{
    protected static function page(): string
    {
        return 'register';
    }

    /**
     * @return array<string, mixed>
     */
    protected function props(Request $request): array
    {
        return [
            'identifierField' => $this->identifierField(),
            'asksEmail' => app(RegisterAction::class)::asksEmail(),
            'loginUrl' => Guardian::getLoginUrl(),
            'fields' => array_fill_keys(array_keys(Guardian::getRegistrationFields()), null),
        ];
    }

    /**
     * @return mixed
     */
    public function submit(Request $request)
    {
        $action = app(RegisterAction::class);
        $data = $request->validate($action::rules(), [], $action::validationAttributes());

        $result = $action($data);

        return $this->respond(
            $result->toResponse($this->feature()->getResponse()),
            $request,
        );
    }
}
