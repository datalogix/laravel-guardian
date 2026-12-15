<?php

namespace Datalogix\Guardian\Tests\Fixtures;

use Datalogix\Guardian\Testing\Concerns\AssertsTranslatedPages;
use Datalogix\Guardian\Testing\Concerns\ChecksPageTranslations;
use Datalogix\Guardian\Testing\Concerns\ChecksPublishedTranslations;
use Datalogix\Guardian\Testing\Concerns\MakesInertiaRequests;
use Datalogix\Guardian\Testing\TestCase;

/**
 * The test case of a plugin, with the testing traits: PHPStan doesn't analyse tests/, so it analyses them through this class.
 */
abstract class PluginTestCase extends TestCase
{
    use AssertsTranslatedPages, ChecksPageTranslations, ChecksPublishedTranslations, MakesInertiaRequests;
}
