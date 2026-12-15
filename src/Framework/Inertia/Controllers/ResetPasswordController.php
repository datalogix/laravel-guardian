<?php

namespace Datalogix\Guardian\Framework\Inertia\Controllers;

use Datalogix\Guardian\Actions\ResetPassword as ResetPasswordAction;
use Illuminate\Http\Request;

class ResetPasswordController extends PageController
{
    protected static function page(): string
    {
        return 'reset-password';
    }

    /**
     * @return array<string, mixed>
     */
    protected function props(Request $request): array
    {
        return [
            'identifierField' => $this->identifierField(),
            'token' => $request->route('token') ?? $request->string('token')->toString(),
            'identifier' => $request->string('identifier')->toString(),
        ];
    }

    /**
     * @return mixed
     */
    public function submit(Request $request)
    {
        $action = app(ResetPasswordAction::class);
        $data = $request->validate($action::rules(), [], $action::validationAttributes());

        $status = $action($data);

        return $this->respond(
            $this->feature()->makeResponse(['status' => $status]),
            $request,
        );
    }
}
