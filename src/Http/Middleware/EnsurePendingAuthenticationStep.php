<?php

namespace Datalogix\Guardian\Http\Middleware;

use Closure;
use Datalogix\Guardian\Contracts\AuthenticationStep;
use Datalogix\Guardian\Exceptions\AuthenticationStepConfigurationException;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The middleware of the page of an authentication step: without its pending state the user goes back to log in, as
 * one it can't be completed by does, with the login forgotten; otherwise `authorize()` checks the user.
 */
abstract class EnsurePendingAuthenticationStep
{
    /**
     * The name of the step in the fortress, like `two-factor-challenge`.
     */
    abstract protected function stepName(): string;

    /**
     * Of the fortress of the request, which `SetUpFortress` has set by now.
     *
     * @throws AuthenticationStepConfigurationException When the fortress has no step of that name.
     */
    protected function step(): AuthenticationStep
    {
        return Guardian::getAuthenticationStep($this->stepName());
    }

    public function handle(Request $request, Closure $next): Response
    {
        // `AbstractAuthenticationStep` expires a login left waiting; a step implementing the contract without it may
        // not, so the expired one and the state of every step are forgotten here.
        $flow = app(PostAuthenticationFlow::class);
        $flow->forgetExpired();

        $step = $this->step();

        if (! $step->hasPendingState()) {
            return redirect()->to(Guardian::getLoginOrHomeUrl());
        }

        $user = $step->resolveUser();

        if (! $step->canBeCompletedBy($user)) {
            $flow->abandon(Guardian::getCurrentOrDefaultFortress());

            return redirect()->to(Guardian::getLoginOrHomeUrl());
        }

        $step->authorize($user);

        return $next($request);
    }
}
