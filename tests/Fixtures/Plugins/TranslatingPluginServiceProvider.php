<?php

namespace Datalogix\Guardian\Tests\Fixtures\Plugins;

use Datalogix\Guardian\Support\Plugins\RegistersPluginFiles;
use Illuminate\Support\ServiceProvider;

/**
 * A plugin translating a line of Guardian too, like a page of its own with the "Log in" link.
 */
class TranslatingPluginServiceProvider extends ServiceProvider
{
    use RegistersPluginFiles;

    public function boot(): void
    {
        $this->registerTranslations(__DIR__.'/lang', 'guardian-translating');
    }
}
