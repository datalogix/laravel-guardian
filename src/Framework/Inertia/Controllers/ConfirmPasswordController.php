<?php

namespace Datalogix\Guardian\Framework\Inertia\Controllers;

use Datalogix\Guardian\Actions\ConfirmPassword as ConfirmPasswordAction;
use Illuminate\Http\Request;

class ConfirmPasswordController extends PageController
{
    protected static function page(): string
    {
        return 'confirm-password';
    }

    /**
     * @return mixed
     */
    public function submit(Request $request)
    {
        $action = app(ConfirmPasswordAction::class);
        $data = $request->validate($action::rules());

        $action($data);

        return $this->respond(
            $this->feature()->makeResponse(),
            $request,
        );
    }
}
