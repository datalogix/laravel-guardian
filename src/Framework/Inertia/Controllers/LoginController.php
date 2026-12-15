<?php

namespace Datalogix\Guardian\Framework\Inertia\Controllers;

use Datalogix\Guardian\Actions\Login as LoginAction;
use Datalogix\Guardian\Guardian;
use Illuminate\Http\Request;

class LoginController extends PageController
{
    protected static function page(): string
    {
        return 'login';
    }

    /**
     * @return array<string, mixed>
     */
    protected function props(Request $request): array
    {
        return [
            'identifierField' => $this->identifierField(),
            'forgotPasswordUrl' => Guardian::getForgotPasswordUrl(),
            'registerUrl' => Guardian::getRegisterUrl(),
        ];
    }

    /**
     * @return mixed
     */
    public function submit(Request $request)
    {
        $action = app(LoginAction::class);
        $data = $request->validate($action::rules(), [], $action::validationAttributes());

        $result = $action($data, $request->boolean('remember'));

        return $this->respond(
            $result->toResponse($this->feature()->getResponse()),
            $request,
        );
    }
}
