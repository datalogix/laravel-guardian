<?php

namespace Datalogix\Guardian\Tests\Fixtures;

use Datalogix\Guardian\Testing\Concerns\RendersTallkitViews;
use Datalogix\Guardian\Testing\TestCase;

/**
 * The test case of a plugin rendering the tallkit views: PHPStan analyses the trait through this class.
 */
abstract class PluginTallkitTestCase extends TestCase
{
    use RendersTallkitViews;
}
