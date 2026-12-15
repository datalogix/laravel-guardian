<?php

namespace Datalogix\Guardian\Tests\Fixtures\Plugins;

use Datalogix\Guardian\AbstractPlugin;
use Datalogix\Guardian\Fortress;
use Illuminate\Contracts\Config\Repository;

class RecordingPlugin extends AbstractPlugin
{
    /**
     * @var array<int, array{0: string, 1: string}> The hook and the ID of the fortress it ran for.
     */
    public array $calls = [];

    public function __construct(
        public Repository $config,
        public ?string $option = null,
    ) {}

    public function getId(): string
    {
        return 'recording';
    }

    public function register(Fortress $fortress): void
    {
        $this->calls[] = ['register', $fortress->getId()];
    }

    public function validate(Fortress $fortress): void
    {
        $this->calls[] = ['validate', $fortress->getId()];
    }
}
