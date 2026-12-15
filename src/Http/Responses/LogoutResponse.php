<?php

namespace Datalogix\Guardian\Http\Responses;

use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Framework\Inertia\InertiaAdapter;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Routing\Redirector;
use Illuminate\Contracts\Support\Responsable;
use Inertia\Inertia;

class LogoutResponse implements Responsable
{
    public function toResponse($request)
    {
        $response = Redirector::redirectToLogin();

        // The pages of the previous session go from the browser history Inertia encrypts, when it does.
        if (class_exists(Inertia::class) && Guardian::getCurrentOrDefaultFortress()->getFramework() === Framework::Inertia) {
            Inertia::clearHistory();
        }

        // Logging out from an Inertia page, the next one may not be one, like a Livewire login: a full visit.
        return InertiaAdapter::adaptRedirect($response, $request, navigate: false);
    }
}
