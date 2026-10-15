<?php

namespace Datalogix\Guardian\Support;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\SignedIn;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Middleware\AuthenticateSession;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Session;

class PostAuthenticationFlow
{
    /**
     * `$method` is how the user proved who they are: `password`, `sign_up`, or one of a plugin.
     * `$context` is kept for the steps and the callbacks until signing in ends, and `$details` are recorded with the
     * sign-in, like what a plugin tells about how it happened.
     */
    public function handle(Authenticatable $user, bool $remember = false, string $method = 'password', array $context = [], array $details = []): AuthenticationFlowResult
    {
        // Kept until signing in ends, maybe after a step passed in a later request.
        // Replaced on every sign-in, so the context of an abandoned one is never used by the next.
        Session::put($this->methodSessionKey(), array_filter(['method' => $method, 'context' => $context, 'details' => $details]));

        $signIn = new SignIn($user, $remember, $method, $context, $details);
        $steps = $this->fortress()->getAuthenticationSteps();

        foreach ($steps as $name => $step) {
            if (! $step->isRequired($signIn)) {
                continue;
            }

            foreach (Arr::except($steps, $name) as $other) {
                $other->clear();
            }

            $step->start($signIn);

            Session::regenerate();

            return AuthenticationFlowResult::pending($name);
        }

        $this->finalize($user, $remember);

        return AuthenticationFlowResult::authenticated();
    }

    /**
     * `$details` are recorded with the sign-in, such as the step passed: `['terms' => 'accepted']`.
     */
    public function finalize(Authenticatable $user, bool $remember = false, array $details = []): void
    {
        $stored = Session::pull($this->methodSessionKey(), []);
        $fortress = $this->fortress();
        $details = [...$stored['details'] ?? [], ...$details];
        $signIn = new SignIn($user, $remember, $stored['method'] ?? 'password', $stored['context'] ?? [], $details);

        foreach ($fortress->getBeforeSignInCallbacks() as $callback) {
            $callback($signIn);
        }

        Guardian::auth()->login($user, $remember);

        // Signed in another way meanwhile: a pending registration must not create a second account later.
        foreach ($fortress->getAuthenticationSteps() as $step) {
            $step->clear();
        }

        Session::regenerate();

        AuthenticateSession::storePasswordHash($user);
        AuthenticateSession::storeFingerprints($user);

        if ($user instanceof Model) {
            $recorded = [...Arr::only($stored, ['method']), ...$details];

            foreach ($fortress->getSignInDetails() as $callback) {
                $recorded = [...$recorded, ...$callback($signIn)];
            }

            $fortress->recordAccountEvent($user, AccountEvent::LoginSucceeded, array_filter($recorded));
        }

        foreach ($fortress->getAfterSignInCallbacks() as $callback) {
            $callback($signIn);
        }

        event(new SignedIn($fortress, $signIn));
    }

    protected function fortress(): Fortress
    {
        return Guardian::getCurrentOrDefaultFortress();
    }

    protected function methodSessionKey(): string
    {
        return 'guardian.'.$this->fortress()->getId().'.sign-in';
    }
}
