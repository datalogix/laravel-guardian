<?php

namespace Datalogix\Guardian;

use Datalogix\Guardian\Contracts\AuthenticationStep;
use Datalogix\Guardian\Support\Flow\LoginAttempt;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * The defaults of a step: a subclass implements `isRequired()`, `getResponse()` and `clear()`, and `start()` when its
 * page needs a state of its own. A method the contract gains later comes with a default here.
 */
abstract class AbstractAuthenticationStep implements AuthenticationStep
{
    /**
     * Its own fortress, not the one of the request: a step may be checked from another one, like a Livewire update.
     */
    public function __construct(
        protected Fortress $fortress,
    ) {}

    public function start(LoginAttempt $login): void {}

    /**
     * Whether the login of its fortress is waiting on this step: a step keeping a state of its own checks it too.
     */
    public function hasPendingState(): bool
    {
        return $this->findPendingLogin() !== null;
    }

    /**
     * The user of the login waiting on this step, as `PostAuthenticationFlow` keeps it.
     */
    public function resolveUser(): ?Authenticatable
    {
        [$class, $id] = $this->findPendingLogin()['user'] ?? [null, null];

        $user = $id === null ? null : $this->fortress->getUserProvider()->retrieveById($id);

        return $user !== null && $user::class === $class ? $user : null;
    }

    public function canBeCompletedBy(?Authenticatable $user): bool
    {
        return $user instanceof Authenticatable;
    }

    public function authorize(?Authenticatable $user): void
    {
        // No user any more, or blocked since logging in started: passing the step must not log them in. The whole
        // login is forgotten, so the next visit goes back to log in instead of being refused again until it expires.
        if (! $user instanceof Authenticatable || $this->fortress->cannotAccess($user)) {
            $this->clear();
            app(PostAuthenticationFlow::class)->abandon($this->fortress);

            abort(403);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function findPendingLogin(): ?array
    {
        $pendingLogin = app(PostAuthenticationFlow::class)->findPendingLogin($this->fortress);
        $stepName = array_search($this, $this->fortress->getAuthenticationSteps(), true);

        return $stepName !== false && ($pendingLogin['step'] ?? null) === $stepName ? $pendingLogin : null;
    }

    /**
     * Under the fortress logging in: fortresses share the session, and one must not finish the step of another.
     */
    protected function sessionKey(string $suffix): string
    {
        return $this->fortress->sessionKey($suffix);
    }
}
