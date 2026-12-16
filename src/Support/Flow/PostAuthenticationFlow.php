<?php

namespace Datalogix\Guardian\Support\Flow;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\LoggedIn;
use Datalogix\Guardian\Exceptions\AuthenticationStepNotPendingException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Session\SessionState;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PostAuthenticationFlow
{
    /**
     * The `context` of `$login` is kept in the session while a step is pending, for the steps and the callbacks: no
     * secrets in it. Without `$fortress`, the one of the request, or else the default one, logs the user in.
     *
     * @throws HttpException When the fortress keeps the user out, with a 403: nothing is left pending.
     */
    public function handle(LoginAttempt $login, ?Fortress $fortress = null): PostAuthenticationFlowResult
    {
        // Replaced on every login, so the context of an abandoned one is never used by the next.
        return $this->run($fortress ?? $this->currentFortress(), $login->user, [
            'user' => [$login->user::class, (string) $login->user->getAuthIdentifier()],
            'remember' => $login->remember,
            'method' => $login->method,
            'context' => $login->context,
            'details' => $login->details,
        ]);
    }

    /**
     * Once the page of a step is done: logging in goes on with the next step it requires, and ends after the last one.
     * `$details` are recorded with the login, such as the step passed: `['terms' => 'accepted']`. A step passes its
     * own `$fortress`, which may not be the one of the request.
     *
     * @param  array<string, mixed>  $details
     *
     * @throws AuthenticationStepNotPendingException When this login is not waiting on that step for that user.
     * @throws HttpException When the fortress no longer lets the user in, with a 403: the login is forgotten.
     */
    public function complete(string $step, Authenticatable $user, array $details = [], ?Fortress $fortress = null): PostAuthenticationFlowResult
    {
        $fortress ??= $this->currentFortress();
        $state = $this->findPendingLogin($fortress);
        $stepNames = array_keys($fortress->getAuthenticationSteps());

        if ($state === null
            || ($state['step'] ?? null) !== $step
            || ($state['user'] ?? null) !== [$user::class, (string) $user->getAuthIdentifier()]
            || ! in_array($step, $stepNames, true)) {
            throw AuthenticationStepNotPendingException::forStep($fortress->getId(), $step);
        }

        $state['details'] = [...$state['details'], ...$details];

        return $this->run($fortress, $user, $state, array_slice($stepNames, array_search($step, $stepNames, true) + 1));
    }

    /**
     * A login left waiting longer than `authenticationStepTimeoutSeconds()`, as on a shared computer, starts over: it
     * is forgotten, with the state of its steps.
     */
    public function forgetExpired(?Fortress $fortress = null): void
    {
        $this->findPendingLogin($fortress ?? $this->currentFortress());
    }

    /**
     * The login a fortress is waiting on: `step` is the name of its step, `user` its user as `[class, id]`, and
     * `remember`, `method`, `context`, `details` and `started_at` the rest. One waiting longer than
     * `authenticationStepTimeoutSeconds()` is abandoned.
     *
     * @return array<string, mixed>|null
     */
    public function findPendingLogin(Fortress $fortress): ?array
    {
        $sessionState = app(SessionState::class);
        $key = $this->sessionKey($fortress);

        if ($sessionState->get($key) === null) {
            return null;
        }

        $state = $sessionState->getUnexpired($key, $fortress->getLoginSettings()->authenticationStepTimeoutSeconds);

        if ($state === null) {
            $this->abandon($fortress);
        }

        return $state;
    }

    /**
     * Forgets the login a fortress is waiting on, with the state of its steps: the user starts over.
     */
    public function abandon(Fortress $fortress): void
    {
        $this->clearSteps($fortress);

        app(SessionState::class)->forget($this->sessionKey($fortress));
    }

    /**
     * Runs the first step this login requires among `$stepNames` (every step when null), or logs the user in.
     *
     * @param  array<string, mixed>  $state
     * @param  list<string>|null  $stepNames
     */
    protected function run(Fortress $fortress, Authenticatable $user, array $state, ?array $stepNames = null): PostAuthenticationFlowResult
    {
        // Here rather than in each way of logging in, like a plugin's, so none lets in a user the fortress keeps out,
        // nor starts a step for one. Also one blocked since logging in started: pages that skip the middleware of the
        // step, like Livewire's updates, end here.
        if ($fortress->cannotAccess($user)) {
            $this->abandon($fortress);

            abort(403);
        }

        $login = new LoginAttempt($user, $state['remember'], $state['method'], $state['context'], $state['details']);
        $steps = $fortress->getAuthenticationSteps();
        $sessionState = app(SessionState::class);
        $key = $this->sessionKey($fortress);

        // A step failing to tell whether it is required, or to start, leaves nothing pending, not even an earlier
        // login.
        $sessionState->forget($key);

        foreach ($stepNames === null ? $steps : Arr::only($steps, $stepNames) as $name => $step) {
            if (! $step->isRequired($login)) {
                continue;
            }

            foreach (Arr::except($steps, $name) as $other) {
                $other->clear();
            }

            $step->start($login);

            // Kept until logging in ends: only this step can carry it on, and only for this user. The time to live
            // counts from the first step.
            isset($state['started_at'])
                ? $sessionState->put($key, [...$state, 'step' => $name])
                : $sessionState->start($key, [...$state, 'step' => $name]);

            // The session now carries a login past its password: a new id, so one fixed beforehand cannot carry it on.
            Session::regenerate();

            return PostAuthenticationFlowResult::pending($name, $fortress);
        }

        // Before the callbacks, which may throw: no step is left pending without its login. Also, when logged in
        // another way meanwhile, a pending registration must not create a second account later.
        $this->clearSteps($fortress);

        $this->login($fortress, $login);

        return PostAuthenticationFlowResult::authenticated();
    }

    protected function login(Fortress $fortress, LoginAttempt $login): void
    {
        $user = $login->user;
        $settings = $fortress->getLoginSettings();

        foreach ($settings->beforeLogin as $callback) {
            $callback($login, $fortress);
        }

        // Laravel's confirmation tells no user apart: another one logging in to the session does not inherit it.
        if (! $fortress->isCurrentUser($user)) {
            Session::forget('auth.password_confirmed_at');
        }

        $fortress->auth()->login($user, $login->remember);

        // Laravel's session guard already gives the session a new id, but keeps the CSRF token. Another guard may do
        // neither, a subclass of it included: one may override how it updates the session.
        if ($fortress->auth()::class === SessionGuard::class) {
            Session::regenerateToken();
        } else {
            Session::regenerate();
        }

        $fortress->storeSessionPasswordHash($user);

        foreach ($settings->context as $callback) {
            $login = $login->withContext($callback($login, $fortress));
        }

        if ($user instanceof Model) {
            $recorded = ['method' => $login->method, ...$login->details];

            foreach ($settings->details as $callback) {
                $recorded = [...$recorded, ...$callback($login, $fortress)];
            }

            // Set again, so no detail tells another way of logging in. It stays the first key.
            $recorded['method'] = $login->method;

            $fortress->recordAccountEvent($user, AccountEvent::LoggedIn, array_filter($recorded, fn (mixed $value): bool => $value !== null));
        }

        // Before the hooks: one throwing must not keep the listeners, like the sessions of a plugin, from a user
        // logged in.
        event(new LoggedIn($fortress, $login));

        foreach ($settings->afterLogin as $callback) {
            $callback($login, $fortress);
        }
    }

    protected function clearSteps(Fortress $fortress): void
    {
        foreach ($fortress->getAuthenticationSteps() as $step) {
            $step->clear();
        }
    }

    protected function currentFortress(): Fortress
    {
        return Guardian::getCurrentOrDefaultFortress();
    }

    protected function sessionKey(Fortress $fortress): string
    {
        return $fortress->sessionKey('pending-login');
    }
}
