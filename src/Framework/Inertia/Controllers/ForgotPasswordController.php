<?php

namespace Datalogix\Guardian\Framework\Inertia\Controllers;

use Datalogix\Guardian\Actions\ForgotPassword as ForgotPasswordAction;
use Datalogix\Guardian\Guardian;
use Illuminate\Http\Request;

class ForgotPasswordController extends PageController
{
    protected static function page(): string
    {
        return 'forgot-password';
    }

    /**
     * @return array<string, mixed>
     */
    protected function props(Request $request): array
    {
        return [
            'identifierField' => $this->identifierField(),
            'description' => Guardian::getIdentifierType()->forgotPasswordDescription(),
            'loginUrl' => Guardian::getLoginUrl(),
        ];
    }

    /**
     * @return mixed
     */
    public function submit(Request $request)
    {
        $action = app(ForgotPasswordAction::class);
        $data = $request->validate($action::rules(), [], $action::validationAttributes());

        $status = $action($data);

        return $this->respond(
            $this->feature()->makeResponse(['status' => $status]),
            $request,
        );
    }
}
