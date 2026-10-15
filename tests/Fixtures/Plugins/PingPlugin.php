<?php

namespace Datalogix\Guardian\Tests\Fixtures\Plugins;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Fixtures\Features\PingFeature;
use Datalogix\GuardianPluginKit\AbstractPlugin;

class PingPlugin extends AbstractPlugin
{
    public function __construct(public ?string $middleware = null) {}

    public function getId(): string
    {
        return 'ping';
    }

    public function register(Fortress $fortress): void
    {
        $fortress
            ->feature(PingFeature::class)
            ->authenticatedRouteMiddleware([fn () => $this->middleware]);

        $fortress->getFeature(PingFeature::class)->configure();
    }
}
