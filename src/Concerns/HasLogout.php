<?php

namespace Datalogix\Guardian\Concerns;

use Closure;
use Datalogix\Guardian\Features\Feature;
use Datalogix\Guardian\Features\LogoutFeature;

/**
 * @phpstan-import-type FeatureResponse from Feature
 */
trait HasLogout
{
    public function getLogoutFeature(): LogoutFeature
    {
        return $this->getFeature(LogoutFeature::class);
    }

    /**
     * @param  string|Closure|array<int, string>|false|null  $routeAction
     * @param  FeatureResponse  $response
     * @param  list<string>|null  $aliases
     */
    public function logout(
        string|Closure|array|false|null $routeAction = null,
        ?string $routeSlug = null,
        ?string $routeName = null,
        string|Closure|null $response = null,
        int|false|null $maxAttempts = null,
        ?array $aliases = null,
    ): static {
        $this->getLogoutFeature()->configure(
            $routeAction,
            $routeSlug,
            $routeName,
            $response,
            $maxAttempts,
            aliases: $aliases,
        );

        return $this;
    }

    public function getLogoutUrl(): ?string
    {
        return $this->getLogoutFeature()->getUrl();
    }
}
