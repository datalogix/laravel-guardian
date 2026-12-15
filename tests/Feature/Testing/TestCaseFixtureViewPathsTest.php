<?php

namespace Datalogix\Guardian\Tests\Feature\Testing;

use Datalogix\Guardian\Testing\TestCase;

/**
 * A class, not a Pest file: it overrides fixtureViewPaths(), as a plugin extending the TestCase does.
 */
class TestCaseFixtureViewPathsTest extends TestCase
{
    protected function fixtureViewPaths(): array
    {
        return [__DIR__.'/Fixtures/views/guardian', __DIR__.'/Fixtures/views/fallback'];
    }

    public function test_the_views_of_the_plugin_come_before_those_of_guardian_the_first_directory_first(): void
    {
        $this->assertSame(realpath(__DIR__.'/Fixtures/views/guardian/login.blade.php'), realpath(view('guardian::login')->getPath()));
        $this->assertSame(realpath(__DIR__.'/Fixtures/views/fallback/register.blade.php'), realpath(view('guardian::register')->getPath()));
    }
}
