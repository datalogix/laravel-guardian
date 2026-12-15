<?php

namespace Datalogix\Guardian\Framework\Inertia\Controllers;

use Datalogix\Guardian\Actions\SendVerificationEmail;
use Datalogix\Guardian\Exceptions\EmailVerificationException;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Routing\Redirector;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class EmailVerificationPromptController extends PageController
{
    protected static function page(): string
    {
        return 'email-verification-prompt';
    }

    /**
     * @return mixed
     */
    public function __invoke(Request $request)
    {
        if (Guardian::hasVerifiedEmail(Guardian::user())) {
            return Redirector::redirectIntended();
        }

        return $this->render($request);
    }

    /**
     * @return array<string, mixed>
     */
    protected function props(Request $request): array
    {
        return [
            'logoutUrl' => Guardian::getLogoutUrl(),
        ];
    }

    /**
     * @return mixed
     */
    public function submit(Request $request)
    {
        $user = Guardian::user();

        // Verified meanwhile, like in another tab: nothing left to send.
        if (Guardian::hasVerifiedEmail($user)) {
            return Redirector::redirectIntended();
        }

        try {
            $wasSent = $user instanceof Model && app(SendVerificationEmail::class)($user);
            $parameters = ['wasSent' => $wasSent];
        } catch (EmailVerificationException $exception) {
            $parameters = ['wasSent' => false, 'retryAfterSeconds' => $exception->seconds];
        }

        return $this->respond(
            $this->feature()->makeResponse($parameters),
            $request,
        );
    }
}
