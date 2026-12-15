<?php

namespace Datalogix\Guardian\Http\Responses;

use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Routing\Redirector;
use Datalogix\Guardian\Support\Status;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Support\Facades\Password;

class ForgotPasswordResponse implements Responsable
{
    public function __construct(
        protected string $status
    ) {}

    public function toResponse($request)
    {
        // A fortress revealing accounts also answers that none was found, or that a link was asked for too soon.
        $failed = in_array($this->status, [Password::INVALID_USER, Password::RESET_THROTTLED], true);

        Status::flash($this->status, $failed ? 'danger' : 'success');

        return Redirector::redirect(Guardian::getForgotPasswordFeature()->getUrl());
    }
}
