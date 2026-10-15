<?php

namespace Datalogix\Guardian\Actions;

use Datalogix\Guardian\Actions\Concerns\HasRateLimiter;
use Datalogix\Guardian\Exceptions\EmailVerificationThrottledException;
use Datalogix\Guardian\Exceptions\GuardianException;
use Datalogix\Guardian\Guardian;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Model;

class SendEmailVerificationNotification
{
    use HasRateLimiter;

    public function __invoke(Model $user): bool
    {
        return $this->throttleAction(function () use ($user) {
            if (! $this->shouldSend($user)) {
                return false;
            }

            $this->ensureCanBeSentTo($user);

            $user->sendEmailVerificationNotification();

            return true;
        }, fn (int $seconds) => throw new EmailVerificationThrottledException($seconds), $this->userIdentifier($user), Guardian::getEmailVerificationPromptFeature()->getMaxAttempts(), includeIp: false);
    }

    /**
     * Also checked before a user is created: once saved, the sign-up could no longer fail over it.
     */
    public function ensureCanBeSentTo(Model $user): void
    {
        if ($this->shouldSend($user) && ! method_exists($user, 'notify')) {
            throw new GuardianException('The ['.$user::class.'] model must use the Notifiable trait to receive email verification notifications.');
        }
    }

    /**
     * Per user wherever it is asked from, like the other limits on a user.
     */
    protected function userIdentifier(Model $user): string
    {
        return (string) ($user instanceof Authenticatable ? $user->getAuthIdentifier() : $user->getKey());
    }

    protected function shouldSend(Model $user): bool
    {
        return Guardian::getEmailVerificationVerifyFeature()->hasFeature()
            && $user instanceof MustVerifyEmail
            && ! $user->hasVerifiedEmail();
    }
}
