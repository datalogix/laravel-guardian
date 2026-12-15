<?php

namespace Datalogix\Guardian\Actions\Concerns;

use Closure;
use Datalogix\Guardian\Actions\SendVerificationEmail;
use Datalogix\Guardian\Exceptions\EmailVerificationConfigurationException;
use Datalogix\Guardian\Exceptions\EmailVerificationException;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\VerificationEmail;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Throwable;

trait CreatesAuthenticatableUser
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  Closure(): Throwable  $cannotAccessException
     * @param  Closure(UniqueConstraintViolationException): Throwable  $uniqueViolationException
     * @param  Closure(MassAssignmentException): Throwable  $massAssignmentException
     * @param  array<string, mixed>  $guardianAttributes
     * @param  (Closure(Model&Authenticatable): void)|null  $saved
     *
     * @throws Throwable What the closures give.
     * @throws EmailVerificationConfigurationException When its model would send the e-mail but has no `notify()`.
     */
    protected function createAuthenticatableUser(
        string $modelClass,
        array $attributes,
        Closure $cannotAccessException,
        Closure $uniqueViolationException,
        Closure $massAssignmentException,
        array $guardianAttributes = [],
        ?Closure $saved = null,
    ): Model&Authenticatable {
        try {
            return Guardian::wrapInDatabaseTransaction(function () use ($modelClass, $attributes, $guardianAttributes, $cannotAccessException, $saved): Model&Authenticatable {
                // forceFill: Laravel's default $fillable would silently drop what Guardian sets itself.
                $user = (new $modelClass($attributes))->forceFill($guardianAttributes);

                if (Guardian::cannotAccess($user)) {
                    throw $cannotAccessException();
                }

                app(SendVerificationEmail::class)->ensureCanBeSentTo($user);

                $user->save();

                if ($saved instanceof Closure) {
                    $saved($user);
                }

                return $user;
            });
        } catch (UniqueConstraintViolationException $exception) {
            // Not reported: two registrations racing for one identifier or e-mail is expected, and its SQL holds the
            // values of the user.
            throw $uniqueViolationException($exception);
        } catch (MassAssignmentException $exception) {
            report($exception);

            throw $massAssignmentException($exception);
        }
    }

    /**
     * Dispatches `Registered` and, unless Laravel's own listener does it, sends the verification e-mail: a throttled
     * one is left for the user to ask again from the prompt.
     */
    protected function fireUserRegistered(Model&Authenticatable $user): void
    {
        event(new Registered($user));

        // Otherwise the user would get the verification e-mail twice.
        if (! VerificationEmail::isSentByLaravel()) {
            try {
                app(SendVerificationEmail::class)($user);
            } catch (EmailVerificationException) {
                // The user can ask for it again from the prompt.
            }
        }
    }
}
