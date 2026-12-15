<?php

namespace Datalogix\Guardian\Tests\Fixtures;

use Datalogix\Guardian\Testing\Concerns\RendersBladeViews;
use Datalogix\Guardian\Testing\TestCase;

/**
 * The test case of a plugin rendering the plain Blade views: PHPStan analyses the trait through this class.
 */
abstract class PluginBladeTestCase extends TestCase
{
    use RendersBladeViews;
}
