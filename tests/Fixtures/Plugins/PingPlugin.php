<?php

namespace Datalogix\Guardian\Tests\Fixtures\Plugins;

use Datalogix\Guardian\AbstractPlugin;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Fixtures\Features\PingFeature;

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
            ->authenticatedMiddleware('ping', fn (): ?string => $this->middleware);

        $fortress->getFeature(PingFeature::class)->configure();
    }
}
