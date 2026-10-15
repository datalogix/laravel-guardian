<?php

namespace Datalogix\Guardian\Concerns;

use Datalogix\Guardian\Exceptions\FeatureException;
use Datalogix\Guardian\Features;
use Datalogix\Guardian\Features\Feature;

trait HasFeatures
{
    /**
     * Keyed by the class they were added as, which a replacement keeps.
     *
     * @var array<class-string<Feature>, Feature>
     */
    protected array $features = [];

    /**
     * @var array<class-string<Feature>, class-string<Feature>>
     */
    protected array $featureReplacements = [];

    /**
     * In the order of their routes: of two with the same path, the first registered wins.
     *
     * @return array<int, class-string<Feature>>
     */
    protected function coreFeatures(): array
    {
        return [
            Features\LoginFeature::class,
            Features\LogoutFeature::class,
            Features\ForgotPasswordFeature::class,
            Features\ResetPasswordFeature::class,
            Features\SignUpFeature::class,
            Features\EmailVerificationPromptFeature::class,
            Features\EmailVerificationVerifyFeature::class,
            Features\PasswordConfirmationFeature::class,
            Features\PasswordUpdateFeature::class,
        ];
    }

    /**
     * A class is made for this fortress, with its replacement if there is one.
     */
    public function feature(Feature|string $feature): static
    {
        $class = is_string($feature) ? $feature : $feature::class;

        if (isset($this->features[$class]) || in_array($class, $this->coreFeatures(), true)) {
            throw FeatureException::duplicate($class);
        }

        $this->features[$class] = is_string($feature) ? $this->makeFeature($feature) : $feature;

        return $this;
    }

    /**
     * @param  array<int, Feature|class-string<Feature>>  $features
     */
    public function features(array $features): static
    {
        foreach ($features as $feature) {
            $this->feature($feature);
        }

        return $this;
    }

    /**
     * For this fortress only: binding the class in the container replaces it for all of them.
     *
     * @param  class-string<Feature>  $feature
     * @param  class-string<Feature>  $replacement
     */
    public function replaceFeature(string $feature, string $replacement): static
    {
        if (! is_a($replacement, $feature, true)) {
            throw FeatureException::notASubclass($feature, $replacement);
        }

        // Made already, it may have been configured: replacing it would lose what was set.
        if (isset($this->features[$feature])) {
            throw FeatureException::alreadyInUse($this->getId(), $feature);
        }

        $this->featureReplacements[$feature] = $replacement;

        return $this;
    }

    /**
     * By the class it was added as, or one it extends.
     *
     * @template T of Feature
     *
     * @param  class-string<T>  $feature
     * @return T
     */
    public function getFeature(string $feature): Feature
    {
        if (isset($this->features[$feature])) {
            return $this->features[$feature];
        }

        if (in_array($feature, $this->coreFeatures(), true)) {
            return $this->features[$feature] = $this->makeFeature($feature);
        }

        foreach ($this->features as $registered) {
            if ($registered instanceof $feature) {
                return $registered;
            }
        }

        throw FeatureException::notRegistered($this->getId(), $feature);
    }

    /**
     * The core ones first, then those added, in order. Disabled ones too: `hasFeature()` tells them apart.
     *
     * @return array<int, Feature>
     */
    public function getFeatures(): array
    {
        $core = array_map(fn (string $feature) => $this->getFeature($feature), $this->coreFeatures());

        return [...$core, ...array_values(array_diff_key($this->features, array_flip($this->coreFeatures())))];
    }

    /**
     * Through the container: binding the class replaces it.
     */
    protected function makeFeature(string $feature): Feature
    {
        return app($this->featureReplacements[$feature] ?? $feature, ['fortress' => $this]);
    }
}
