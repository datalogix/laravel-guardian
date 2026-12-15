<?php

namespace Datalogix\Guardian\Http\Responses;

use Datalogix\Guardian\Support\Routing\Redirector;
use Datalogix\Guardian\Support\Status;
use Illuminate\Contracts\Support\Responsable;

class ResetPasswordResponse implements Responsable
{
    public function __construct(
        protected string $status
    ) {}

    public function toResponse($request)
    {
        Status::flash($this->status, 'success');

        return Redirector::redirectToLogin();
    }
}
