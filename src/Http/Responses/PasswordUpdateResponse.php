<?php

namespace Datalogix\Guardian\Http\Responses;

use Datalogix\Guardian\Response\Notifier;
use Illuminate\Contracts\Support\Responsable;

class PasswordUpdateResponse implements Responsable
{
    public function toResponse($request)
    {
        Notifier::notify('Your password has been changed.', 'success');
    }
}
