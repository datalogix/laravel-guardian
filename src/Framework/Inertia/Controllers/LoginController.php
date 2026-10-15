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

    protected function props(Request $request): array
    {
        return [
            'identifier' => $this->identifier(),
            'forgotPasswordUrl' => Guardian::forgotPasswordUrl(),
            'signUpUrl' => Guardian::signUpUrl(),
        ];
    }

    public function submit(Request $request)
    {
        $action = app(LoginAction::class);
        $data = $request->validate($action::rules());

        $result = $action($data, $request->boolean('remember'));

        return $this->respond(
            Guardian::respondToAuthenticationFlow($result, Guardian::getLoginFeature()->getResponse()),
            $request,
        );
    }
}
