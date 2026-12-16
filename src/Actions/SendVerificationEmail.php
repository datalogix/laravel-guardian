<?php

namespace Datalogix\Guardian\Actions;

use Datalogix\Guardian\Actions\Concerns\HasRateLimiter;
use Datalogix\Guardian\Exceptions\EmailVerificationConfigurationException;
use Datalogix\Guardian\Exceptions\EmailVerificationException;
use Datalogix\Guardian\Guardian;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Model;

class SendVerificationEmail
{
    use HasRateLimiter;

    /**
     * Whether the e-mail was sent: not when the feature is off, the model lacks `MustVerifyEmail` or the e-mail is
     * already verified.
     *
     * @throws EmailVerificationException When a limit of the prompt is reached, with its `seconds`.
     * @throws EmailVerificationConfigurationException When its model would send the e-mail but has no `notify()`.
     */
    public function __invoke(Model $user): bool
    {
        // Before the throttle: nothing to send uses none of the attempts.
        if (! $user instanceof MustVerifyEmail || ! $this->shouldSend($user)) {
            return false;
        }

        $onLockout = fn (int $seconds): never => throw EmailVerificationException::rateLimited($seconds);
        $key = $this->userKey($user);

        // Per user from every IP: the user is known, and changing address must not reset the count. A minute's limit,
        // then an hour's, which counts only the attempts the first lets through, so a burst doesn't use it up.
        return $this->throttleAction(
            fn (): bool => $this->throttleAction(function () use ($user): bool {
                $this->ensureCanBeSentTo($user);

                $user->sendEmailVerificationNotification();

                return true;
            }, $onLockout, "{$key}:hour", Guardian::getEmailVerificationPromptMaxAttemptsPerHour(), includeIp: false, decaySeconds: 3600),
            $onLockout,
            $key,
            Guardian::getEmailVerificationPromptFeature()->getMaxAttempts(),
            includeIp: false,
        );
    }

    /**
     * Also checked before a user is created: once saved, the registration could no longer fail over it.
     *
     * @throws EmailVerificationConfigurationException When its model would send the e-mail but has no `notify()`.
     */
    public function ensureCanBeSentTo(Model $user): void
    {
        if ($this->shouldSend($user) && ! method_exists($user, 'notify')) {
            throw EmailVerificationConfigurationException::notNotifiable($user::class);
        }
    }

    protected function shouldSend(Model $user): bool
    {
        return Guardian::getVerifyEmailFeature()->isEnabled()
            && $user instanceof MustVerifyEmail
            && ! $user->hasVerifiedEmail();
    }
}
