<?php

namespace Datalogix\Guardian\Http\Responses;

use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Routing\Redirector;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Support\Facades\Session;

class LoginResponse implements Responsable
{
    public function toResponse($request)
    {
        return $this->redirectAfterLogin();
    }

    /**
     * To the page of the first unmet requirement, or else the intended page (home without one). An intended exempt
     * page, like the e-mail verification link a guest opened, comes first, as it meets the requirement itself.
     */
    protected function redirectAfterLogin(): mixed
    {
        $fortress = Guardian::getCurrentOrDefaultFortress();
        $requirement = $fortress->findUnmetAuthenticatedRequirement($fortress->user());
        $intended = Session::get('url.intended');

        if ($requirement === null || (is_string($intended) && $fortress->isRequirementExemptUrl($intended))) {
            return Redirector::redirectIntended();
        }

        return Redirector::redirect($requirement['url']);
    }
}
