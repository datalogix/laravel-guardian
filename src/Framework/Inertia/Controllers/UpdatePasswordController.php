<?php

namespace Datalogix\Guardian\Framework\Inertia\Controllers;

use Datalogix\Guardian\Actions\UpdatePassword as UpdatePasswordAction;
use Datalogix\Guardian\Guardian;
use Illuminate\Http\Request;

class UpdatePasswordController extends PageController
{
    protected static function page(): string
    {
        return 'update-password';
    }

    protected function props(Request $request): array
    {
        return [
            'requiresCurrentPassword' => ! UpdatePasswordAction::currentPasswordIsOptional(),
        ];
    }

    public function submit(Request $request)
    {
        $action = app(UpdatePasswordAction::class);
        $data = $request->validate($action::rules());

        $action($data);

        return $this->respond(
            app(Guardian::getPasswordUpdateFeature()->getResponse()),
            $request,
        );
    }
}
