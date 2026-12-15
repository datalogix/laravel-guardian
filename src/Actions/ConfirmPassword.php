<?php

namespace Datalogix\Guardian\Actions;

use Datalogix\Guardian\Actions\Concerns\HasRateLimiter;
use Datalogix\Guardian\Actions\Concerns\UsesTimebox;
use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\UserProvider;

class ConfirmPassword
{
    use HasRateLimiter;
    use UsesTimebox;

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws PasswordConfirmationException When nobody is logged in, the password is wrong, or the limit is reached.
     */
    public function __invoke(array $data = []): void
    {
        $fortress = Guardian::getCurrentOrDefaultFortress();
        $auth = $fortress->auth();
        $user = $auth->user();

        if (! $user) {
            throw PasswordConfirmationException::invalid();
        }

        $maxAttempts = $fortress->getConfirmPasswordFeature()->getMaxAttempts();
        // Per user from every IP: the user is known, and changing address must not reset the count.
        $throttleKey = $this->throttleKey($this->userKey($user), includeIp: false);

        $this->reserveAttempt(
            $throttleKey,
            $maxAttempts,
            fn (int $seconds): never => throw PasswordConfirmationException::rateLimited($seconds)
        );

        if (! $this->timeboxedConfirm($fortress, $auth, $user, $data)) {
            throw PasswordConfirmationException::invalid();
        }

        $this->clearAttempts($throttleKey, $maxAttempts);

        $fortress->markPasswordConfirmed();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function timeboxedConfirm(Fortress $fortress, Guard $auth, Authenticatable $user, array $data): bool
    {
        return $this->timeboxed(function ($timebox) use ($fortress, $auth, $user, $data): bool {
            $valid = $this->passwordIsValid($fortress, $auth, $user, $data);

            // Only a correct password returns early, so timing does not reveal a wrong one.
            if ($valid) {
                $timebox->returnEarly();
            }

            return $valid;
        });
    }

    /**
     * Checked against the logged-in user itself through the provider: looked up again by its identifier, it could be
     * another record's. A guard without a provider can only `validate()` by the identifier.
     *
     * @param  array<string, mixed>  $data
     */
    protected function passwordIsValid(Fortress $fortress, Guard $auth, Authenticatable $user, array $data): bool
    {
        if (($provider = $fortress->findUserProvider()) instanceof UserProvider) {
            return $provider->validateCredentials($user, ['password' => (string) ($data['password'] ?? '')]);
        }

        $identifier = $fortress->getIdentifierType();

        return $auth->validate([...$data, $identifier->value => data_get($user, $identifier->value)]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            // Not the rules of a new password: a stricter policy must not lock users out.
            'password' => ['required', 'string'],
        ];
    }
}
