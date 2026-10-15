<?php

namespace Datalogix\Guardian\Http\Responses;

use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Response\Redirector;
use Illuminate\Contracts\Support\Responsable;

class SignUpResponse implements Responsable
{
    public function toResponse($request)
    {
        $requirement = Guardian::getUnmetSignedInRequirement(Guardian::user());

        return $requirement ? $requirement() : Redirector::redirectIntended();
    }
}
