<?php

namespace Datalogix\Guardian\Http\Middleware;

use BadMethodCallException;
use Closure;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Concerns\RedirectsToSignIn;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession as BaseAuthenticateSession;
use Illuminate\Support\Facades\Session;

/**
 * Must run after Authenticate, which makes the request use the fortress guard.
 */
class AuthenticateSession extends BaseAuthenticateSession
{
    use RedirectsToSignIn;

    /**
     * On the application's own routes, outside any fortress, `$fortress` tells whose sessions to check:
     * without it, the default fortress's.
     */
    public function handle($request, Closure $next, ?string $fortress = null)
    {
        if ($fortress === null) {
            return $this->authenticateSession($request, $next);
        }

        $previous = Guardian::getCurrentFortress();
        Guardian::setCurrentFortress(Guardian::getFortress($fortress));

        try {
            return $this->authenticateSession($request, $next);
        } finally {
            Guardian::setCurrentFortress($previous);
        }
    }

    protected function authenticateSession(Request $request, Closure $next): mixed
    {
        $this->ensureFingerprintsAreUnchanged($request);
        $this->ensureSessionWasNotSignedOut($request);

        return parent::handle($request, $next);
    }

    protected function ensureFingerprintsAreUnchanged(Request $request): void
    {
        $user = $request->user();

        if (! $request->hasSession() || ! $user) {
            return;
        }

        foreach (Guardian::getSessionFingerprints() as $name => $fingerprint) {
            $stored = $request->session()->get(static::fingerprintSessionKey($name));

            // Signed in before it was kept: kept from now on.
            if (! is_string($stored)) {
                $request->session()->put(static::fingerprintSessionKey($name), static::hashFingerprint($fingerprint($user, Guardian::getCurrentOrDefaultFortress())));

                continue;
            }

            $current = static::hashFingerprint($fingerprint($user, Guardian::getCurrentOrDefaultFortress()));

            // Turned into nothing keeps nobody out: the session stays.
            if ($current !== '' && ! hash_equals($stored, $current)) {
                $this->logout($request);
            }
        }
    }

    protected function ensureSessionWasNotSignedOut(Request $request): void
    {
        $user = $request->user();

        if (! $request->hasSession() || ! $user instanceof Model) {
            return;
        }

        foreach (Guardian::getSessionChecks() as $check) {
            if (! $check($user, Guardian::getCurrentOrDefaultFortress())) {
                $this->logout($request);
            }
        }
    }

    /**
     * On sign-in, and when this session changes one, so only the other sessions are signed out.
     */
    public static function storeFingerprints(Authenticatable $user): void
    {
        foreach (Guardian::getSessionFingerprints() as $name => $fingerprint) {
            Session::put(static::fingerprintSessionKey($name), static::hashFingerprint($fingerprint($user, Guardian::getCurrentOrDefaultFortress())));
        }
    }

    /**
     * Per fortress, as two fortresses on one guard may each have their own settings.
     */
    protected static function fingerprintSessionKey(string $name): string
    {
        return "guardian_fingerprint_{$name}_".Guardian::getId();
    }

    /**
     * Empty for nothing, so a value given later is noticed.
     */
    protected static function hashFingerprint(?string $fingerprint): string
    {
        return $fingerprint === null ? '' : hash_hmac('sha256', $fingerprint, (string) config('app.key'));
    }

    /**
     * Stored on sign-in: a password reset before the next request must still sign it out.
     */
    public static function storePasswordHash(Authenticatable $user): void
    {
        $passwordHash = $user->getAuthPassword();

        if (! $passwordHash) {
            return;
        }

        $guard = Guardian::auth();

        // A guard without hashPasswordForCookie() keeps the hash as it is: a macroable one only finds out by calling it.
        try {
            if (is_callable([$guard, 'hashPasswordForCookie'])) {
                $passwordHash = $guard->hashPasswordForCookie($passwordHash);
            }
        } catch (BadMethodCallException) {
        }

        Session::put('password_hash_'.Guardian::getGuard(), $passwordHash);
    }

    protected function redirectTo(Request $request)
    {
        return $this->signInUrl();
    }
}
