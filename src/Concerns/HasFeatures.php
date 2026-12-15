<?php

namespace Datalogix\Guardian\Concerns;

use Datalogix\Guardian\Exceptions\FeatureConfigurationException;
use Datalogix\Guardian\Features\ConfirmPasswordFeature;
use Datalogix\Guardian\Features\EmailVerificationPromptFeature;
use Datalogix\Guardian\Features\Feature;
use Datalogix\Guardian\Features\ForgotPasswordFeature;
use Datalogix\Guardian\Features\LoginFeature;
use Datalogix\Guardian\Features\LogoutFeature;
use Datalogix\Guardian\Features\RegisterFeature;
use Datalogix\Guardian\Features\ResetPasswordFeature;
use Datalogix\Guardian\Features\VerifyEmailFeature;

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
     * In the order their routes are registered and `getFeatures()` lists them. Order never settles a clash: two with
     * the same path throw on registering.
     *
     * @return array<int, class-string<Feature>>
     */
    protected function coreFeatures(): array
    {
        return [
            LoginFeature::class,
            LogoutFeature::class,
            ForgotPasswordFeature::class,
            ResetPasswordFeature::class,
            RegisterFeature::class,
            EmailVerificationPromptFeature::class,
            VerifyEmailFeature::class,
            ConfirmPasswordFeature::class,
        ];
    }

    /**
     * A class is made for this fortress, with its replacement if there is one. It stays off until `configure()` turns
     * it on; a subclass of a core feature goes through `replaceFeature()`.
     *
     * @throws FeatureConfigurationException When it isn't a feature, is added twice, extends a core one or isn't of its replacement.
     */
    public function feature(Feature|string $feature): static
    {
        $class = is_string($feature) ? $feature : $feature::class;

        if (! is_a($class, Feature::class, true)) {
            throw FeatureConfigurationException::notAFeature($this->idForMessages(), $class);
        }

        if (isset($this->features[$class]) || in_array($class, $this->coreFeatures(), true)) {
            throw FeatureConfigurationException::duplicate($this->idForMessages(), $class);
        }

        foreach ($this->coreFeatures() as $core) {
            if (is_a($class, $core, true)) {
                throw FeatureConfigurationException::extendsCore($this->idForMessages(), $class, $core);
            }
        }

        $replacement = $this->featureReplacements[$class] ?? null;

        // A class becomes the replacement in makeFeature(), but an instance cannot be swapped.
        if ($replacement !== null && $feature instanceof Feature && ! $feature instanceof $replacement) {
            throw FeatureConfigurationException::replacedBeforeAdded($this->idForMessages(), $class, $replacement);
        }

        $this->features[$class] = is_string($feature) ? $this->makeFeature($feature) : $feature;

        return $this;
    }

    /**
     * @param  array<int, Feature|class-string<Feature>>  $features
     *
     * @throws FeatureConfigurationException When `feature()` refuses one of them.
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
     *
     * @throws FeatureConfigurationException When `$replacement` does not extend `$feature`.
     */
    public function replaceFeature(string $feature, string $replacement): static
    {
        if (! is_a($replacement, $feature, true)) {
            throw FeatureConfigurationException::notASubclass($this->idForMessages(), $feature, $replacement);
        }

        $this->featureReplacements[$feature] = $replacement;

        // Made already, by a preset or a method configuring it: the replacement keeps what was set.
        if (isset($this->features[$feature])) {
            $this->features[$feature] = $this->features[$feature]->copyConfigurationTo($this->makeFeature($feature));
        }

        return $this;
    }

    /**
     * By the class it was added as, one it extends, or the class replacing it.
     *
     * @template T of Feature
     *
     * @param  class-string<T>  $feature
     * @return T
     *
     * @throws FeatureConfigurationException When the fortress has no such feature.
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

        // A replacement asked for by its own class, before the feature it replaces was made.
        foreach ($this->featureReplacements as $replaced => $replacement) {
            if (is_a($replacement, $feature, true) && in_array($replaced, $this->coreFeatures(), true)) {
                return $this->getFeature($replaced);
            }
        }

        throw FeatureConfigurationException::unknown($this->idForMessages(), $feature);
    }

    /**
     * The core ones first, then those added, in order. Disabled ones too: `isEnabled()` tells them apart.
     *
     * @return array<int, Feature>
     */
    public function getFeatures(): array
    {
        $core = array_map(fn (string $feature) => $this->getFeature($feature), $this->coreFeatures());

        return [...$core, ...array_values(array_diff_key($this->features, array_flip($this->coreFeatures())))];
    }

    /**
     * The one showing `$page`, like `login`, enabled or not.
     */
    public function findFeatureByPage(string $page): ?Feature
    {
        foreach ($this->getFeatures() as $feature) {
            if ($feature->getPage() === $page) {
                return $feature;
            }
        }

        return null;
    }

    /**
     * Through the container: binding the class replaces it.
     */
    protected function makeFeature(string $feature): Feature
    {
        return app($this->featureReplacements[$feature] ?? $feature, ['fortress' => $this]);
    }
}
