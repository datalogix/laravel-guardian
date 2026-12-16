<?php

namespace Datalogix\Guardian\Concerns;

use BackedEnum;
use Closure;
use Datalogix\Guardian\Features\EmailVerificationPromptFeature;
use Datalogix\Guardian\Features\Feature;
use Datalogix\Guardian\Features\VerifyEmailFeature;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Model;

/**
 * @phpstan-import-type FeatureResponse from Feature
 */
trait HasEmailVerification
{
    protected ?bool $isEmailVerificationRequired = null;

    protected int|false $emailVerificationPromptMaxAttemptsPerHour = 10;

    protected function initializeHasEmailVerification(): void
    {
        $this->sendsEmailsWhen('email-verification', fn () => $this->getVerifyEmailFeature()->isEnabled());
    }

    public function getEmailVerificationPromptFeature(): EmailVerificationPromptFeature
    {
        return $this->getFeature(EmailVerificationPromptFeature::class);
    }

    public function getVerifyEmailFeature(): VerifyEmailFeature
    {
        return $this->getFeature(VerifyEmailFeature::class);
    }

    /**
     * Requires a verified e-mail unless `isRequired: false`; a fortress that never calls it requires none. Only the
     * prompt takes aliases: the verify link is signed, and a redirect from another path would not match its signature.
     * The prompt sends the e-mail `promptMaxAttempts` times a minute per user, and `promptMaxAttemptsPerHour` times an
     * hour (10 by default; `false`, or below 1, for no limit), so it can't flood an address.
     *
     * @param  string|Closure|array<int, string>|false|null  $promptRouteAction
     * @param  FeatureResponse  $promptResponse
     * @param  list<string>|null  $promptAliases
     * @param  string|Closure|array<int, string>|false|null  $verifyRouteAction
     * @param  FeatureResponse  $verifyResponse
     */
    public function emailVerification(
        string|Closure|array|false|null $promptRouteAction = null,
        ?string $promptRouteSlug = null,
        ?string $promptRouteName = null,
        string|Closure|null $promptResponse = null,
        int|false|null $promptMaxAttempts = null,
        BackedEnum|string|null $promptLayout = null,
        ?array $promptAliases = null,
        string|Closure|array|false|null $verifyRouteAction = null,
        ?string $verifyRouteSlug = null,
        ?string $verifyRouteName = null,
        string|Closure|null $verifyResponse = null,
        int|false|null $verifyMaxAttempts = null,
        ?bool $isRequired = null,
        int|false|null $promptMaxAttemptsPerHour = null,
    ): static {
        $this->getEmailVerificationPromptFeature()->configure(
            $promptRouteAction,
            $promptRouteSlug,
            $promptRouteName,
            $promptResponse,
            $promptMaxAttempts,
            $promptLayout,
            $promptAliases,
        );

        $this->getVerifyEmailFeature()->configure(
            $verifyRouteAction,
            $verifyRouteSlug,
            $verifyRouteName,
            $verifyResponse,
            $verifyMaxAttempts,
            null,
        );

        $this->isEmailVerificationRequired = $isRequired ?? $this->isEmailVerificationRequired ?? true;

        if ($promptMaxAttemptsPerHour !== null) {
            $this->emailVerificationPromptMaxAttemptsPerHour = $promptMaxAttemptsPerHour !== false && $promptMaxAttemptsPerHour > 0 ? $promptMaxAttemptsPerHour : false;
        }

        return $this;
    }

    /**
     * Nothing to verify or send any more: the prompt sends the user on. A model without `MustVerifyEmail` has nothing
     * to verify either, or its user would be stuck on a prompt that sends nothing.
     */
    public function hasVerifiedEmail(?Authenticatable $user): bool
    {
        return $user instanceof Authenticatable && (! $user instanceof MustVerifyEmail || $user->hasVerifiedEmail());
    }

    public function getEmailVerificationPromptUrl(): ?string
    {
        return $this->getEmailVerificationPromptFeature()->getUrl();
    }

    public function getEmailVerificationPromptMaxAttemptsPerHour(): int|false
    {
        return $this->emailVerificationPromptMaxAttemptsPerHour;
    }

    public function isEmailVerificationRequired(): bool
    {
        return (bool) $this->isEmailVerificationRequired;
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public function getVerifyEmailUrl(Model&MustVerifyEmail $user, array $parameters = []): ?string
    {
        if (! $this->getVerifyEmailFeature()->isEnabled()) {
            return null;
        }

        return $this->signedRoute(
            $this->getVerifyEmailFeature()->getRouteName(),
            [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
                ...$parameters,
            ],
            now()->addMinutes(config('auth.verification.expire', 60)),
        );
    }
}
