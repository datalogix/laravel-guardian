<?php

namespace Datalogix\Guardian\Tests\Fixtures\Plugins;

use Datalogix\Guardian\AbstractPlugin;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Fixtures\Features\PingFeature;
use Illuminate\Contracts\Config\Repository;

/**
 * Options in `configure()`, a page they turn on, and a service in the constructor.
 */
class ConfigurablePlugin extends AbstractPlugin
{
    /**
     * @var array<int, string>
     */
    public array $steps = [];

    public bool $trial = false;

    public function __construct(public Repository $config) {}

    public function getId(): string
    {
        return 'configurable';
    }

    protected function setUp(Fortress $fortress): void
    {
        $this->steps[] = 'setUp';

        $fortress->feature(PingFeature::class);
    }

    public function configure(?bool $trial = null, ?bool $page = null, ?string $pageRouteSlug = null): static
    {
        $this->steps[] = 'configure';
        $this->trial = $trial ?? $this->trial;
        $this->configureFeature($this->getPingFeature(), $page, routeSlug: $pageRouteSlug);

        return $this;
    }

    public function getPingFeature(): PingFeature
    {
        return $this->fortress->getFeature(PingFeature::class);
    }

    public function isEnabled(): bool
    {
        return $this->getPingFeature()->isEnabled();
    }
}
