<?php

namespace Datalogix\Guardian\Http\Controllers;

use Datalogix\Guardian\Actions\VerifyEmail;
use Datalogix\Guardian\Guardian;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Foundation\Auth\EmailVerificationRequest;

class VerifyEmailController
{
    public function __invoke(EmailVerificationRequest $request): Responsable
    {
        app(VerifyEmail::class)($request);

        return Guardian::getVerifyEmailFeature()->makeResponse();
    }
}
