<?php

namespace Datalogix\Guardian\Framework\Inertia\Controllers;

use Datalogix\Guardian\Actions\SignUp as SignUpAction;
use Datalogix\Guardian\Guardian;
use Illuminate\Http\Request;

class SignUpController extends PageController
{
    protected static function page(): string
    {
        return 'sign-up';
    }

    protected function props(Request $request): array
    {
        return [
            'identifier' => $this->identifier(),
            'loginUrl' => Guardian::loginUrl(),
            'termsUrl' => Guardian::getSignUpTermsUrl(),
        ];
    }

    public function submit(Request $request)
    {
        $action = app(SignUpAction::class);
        $data = $request->validate($action::rules());

        $result = $action($data);

        return $this->respond(
            Guardian::respondToAuthenticationFlow($result, Guardian::getSignUpFeature()->getResponse()),
            $request,
        );
    }
}
