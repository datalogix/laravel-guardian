<?php

namespace Datalogix\Guardian\Concerns;

use Closure;
use Datalogix\Guardian\Features\LogoutFeature;

trait HasLogout
{
    public function getLogoutFeature(): LogoutFeature
    {
        return $this->getFeature(LogoutFeature::class);
    }

    public function logout(
        string|Closure|array|false|null $routeAction = null,
        ?string $routeSlug = null,
        ?string $routeName = null,
        string|Closure|null $response = null,
        int|false|null $maxAttempts = null,
    ): static {
        $this->getLogoutFeature()->configure(
            $routeAction,
            $routeSlug,
            $routeName,
            $response,
            $maxAttempts,
        );

        return $this;
    }

    public function logoutUrl(): ?string
    {
        return $this->getLogoutFeature()->getUrl();
    }
}
