<?php

namespace Datalogix\Guardian\Concerns;

use BackedEnum;
use Closure;
use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Exceptions\IdentifierValueMissingException;
use Datalogix\Guardian\Features\Feature;
use Datalogix\Guardian\Features\ForgotPasswordFeature;
use Datalogix\Guardian\Features\ResetPasswordFeature;
use Datalogix\Guardian\Support\Database\UserAttributes;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

/**
 * @phpstan-import-type FeatureResponse from Feature
 */
trait HasPasswordReset
{
    protected ?string $passwordBroker = null;

    protected bool $revealsAccounts = false;

    protected function initializeHasPasswordReset(): void
    {
        $this->sendsEmailsWhen('password-reset', fn (): bool => $this->getForgotPasswordFeature()->isEnabled() || $this->getResetPasswordFeature()->isEnabled());
    }

    public function getForgotPasswordFeature(): ForgotPasswordFeature
    {
        return $this->getFeature(ForgotPasswordFeature::class);
    }

    public function getResetPasswordFeature(): ResetPasswordFeature
    {
        return $this->getFeature(ResetPasswordFeature::class);
    }

    /**
     * Only the forgot-password page takes aliases: the link to reset the password is signed, and a redirect from
     * another path would not match its signature.
     *
     * @param  string|Closure|array<int, string>|false|null  $forgotPasswordRouteAction
     * @param  FeatureResponse  $forgotPasswordResponse
     * @param  list<string>|null  $forgotPasswordAliases
     * @param  string|Closure|array<int, string>|false|null  $resetPasswordRouteAction
     * @param  FeatureResponse  $resetPasswordResponse
     */
    public function passwordReset(
        string|Closure|array|false|null $forgotPasswordRouteAction = null,
        ?string $forgotPasswordRouteSlug = null,
        ?string $forgotPasswordRouteName = null,
        string|Closure|null $forgotPasswordResponse = null,
        int|false|null $forgotPasswordMaxAttempts = null,
        BackedEnum|string|null $forgotPasswordLayout = null,
        ?array $forgotPasswordAliases = null,
        string|Closure|array|false|null $resetPasswordRouteAction = null,
        ?string $resetPasswordRouteSlug = null,
        ?string $resetPasswordRouteName = null,
        string|Closure|null $resetPasswordResponse = null,
        int|false|null $resetPasswordMaxAttempts = null,
        BackedEnum|string|null $resetPasswordLayout = null,
        ?string $passwordBroker = null,
        ?bool $revealsAccounts = null,
    ): static {
        $this->getForgotPasswordFeature()->configure(
            $forgotPasswordRouteAction,
            $forgotPasswordRouteSlug,
            $forgotPasswordRouteName,
            $forgotPasswordResponse,
            $forgotPasswordMaxAttempts,
            $forgotPasswordLayout,
            $forgotPasswordAliases,
        );

        $this->getResetPasswordFeature()->configure(
            $resetPasswordRouteAction,
            $resetPasswordRouteSlug,
            $resetPasswordRouteName,
            $resetPasswordResponse,
            $resetPasswordMaxAttempts,
            $resetPasswordLayout,
        );

        $this->passwordBroker = $passwordBroker ?? $this->passwordBroker;
        $this->revealsAccounts = $revealsAccounts ?? $this->revealsAccounts;

        return $this;
    }

    public function getPasswordBroker(): ?string
    {
        return $this->passwordBroker;
    }

    /**
     * Off by default: the forgot-password page answers the same, in the same time, whether the account exists or not,
     * so it cannot tell who has one.
     */
    public function shouldRevealAccountsOnPasswordReset(): bool
    {
        return $this->revealsAccounts;
    }

    /**
     * @param  array<string, mixed>  $parameters
     *
     * @throws IdentifierValueMissingException When the user has no value for the identifier of the fortress.
     */
    public function getResetPasswordUrl(string $token, CanResetPassword|Model|Authenticatable $user, array $parameters = []): ?string
    {
        if (! $this->getResetPasswordFeature()->isEnabled()) {
            return null;
        }

        return URL::signedRoute(
            $this->generateRouteName($this->getResetPasswordFeature()->getRouteName()),
            [
                'identifier' => $this->resolveResetPasswordIdentifierValue($user),
                'token' => $token,
                ...$parameters,
            ],
        );
    }

    protected function resolveResetPasswordIdentifierValue(CanResetPassword|Model|Authenticatable $user): string
    {
        $identifier = $this->getIdentifierType();

        $value = match ($identifier) {
            Identifier::Email => $user->getEmailForPasswordReset(),
            default => data_get($user, $identifier->value),
        };

        if (blank($value)) {
            throw IdentifierValueMissingException::forUser($this->idForMessages(), $identifier->value, $user instanceof Authenticatable || $user instanceof Model ? UserAttributes::keyOf($user) : $user::class);
        }

        return $value;
    }

    public function getForgotPasswordUrl(): ?string
    {
        return $this->getForgotPasswordFeature()->getUrl();
    }
}
