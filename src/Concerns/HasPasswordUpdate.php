<?php

namespace Datalogix\Guardian\Concerns;

use BackedEnum;
use Closure;
use Datalogix\Guardian\Features\PasswordUpdateFeature;

trait HasPasswordUpdate
{
    public function getPasswordUpdateFeature(): PasswordUpdateFeature
    {
        return $this->getFeature(PasswordUpdateFeature::class);
    }

    /**
     * The plugins may refuse the new one, or add rules to it.
     */
    public function passwordUpdate(
        string|Closure|array|false|null $routeAction = null,
        ?string $routeSlug = null,
        ?string $routeName = null,
        string|Closure|null $response = null,
        int|false|null $maxAttempts = null,
        BackedEnum|string|null $layout = null,
    ): static {
        $this->getPasswordUpdateFeature()->configure(
            $routeAction,
            $routeSlug,
            $routeName,
            $response,
            $maxAttempts,
            $layout,
        );

        return $this;
    }

    public function passwordUpdateUrl(): ?string
    {
        return $this->getPasswordUpdateFeature()->getUrl();
    }
}
