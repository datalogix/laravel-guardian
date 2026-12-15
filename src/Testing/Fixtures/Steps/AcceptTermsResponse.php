<?php

namespace Datalogix\Guardian\Testing\Fixtures\Steps;

use Illuminate\Contracts\Support\Responsable;

class AcceptTermsResponse implements Responsable
{
    public function toResponse($request)
    {
        return redirect('/terms');
    }
}
