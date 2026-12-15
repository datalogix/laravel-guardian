<?php

namespace Datalogix\Guardian\Features;

use Datalogix\Guardian\Http\Controllers\VerifyEmailController;
use Datalogix\Guardian\Http\Responses\VerifyEmailResponse;

class VerifyEmailFeature extends Feature
{
    protected function defaultRouteAction(): string
    {
        return VerifyEmailController::class;
    }

    protected function defaultRouteSlug(): string
    {
        return 'email-verification/verify';
    }

    protected function defaultRouteName(): string
    {
        return 'auth.email-verification.verify';
    }

    protected function defaultResponse(): string
    {
        return VerifyEmailResponse::class;
    }

    protected function defaultMaxAttempts(): int|false
    {
        return 5;
    }

    protected function page(): string
    {
        return 'verify-email';
    }

    public function registerRoutes(): void
    {
        $this->registerRoute('get', $this->getRouteSlug().'/{id}/{hash}', [
            ...$this->exemptPageMiddleware(),
            'signed',
            $this->throttleMiddleware(),
        ]);
    }
}
