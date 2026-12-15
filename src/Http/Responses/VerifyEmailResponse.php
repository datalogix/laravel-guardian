<?php

namespace Datalogix\Guardian\Http\Responses;

use Datalogix\Guardian\Support\Routing\Redirector;
use Illuminate\Contracts\Support\Responsable;

class VerifyEmailResponse implements Responsable
{
    public function toResponse($request)
    {
        return Redirector::redirectIntended();
    }
}
