<?php

namespace Datalogix\Guardian\Tests\Feature\Testing;

use Datalogix\Guardian\GuardianServiceProvider;
use Datalogix\Guardian\Testing\TestCase;
use Datalogix\Guardian\Tests\Fixtures\PluginBladeTestCase;
use Datalogix\Guardian\Tests\Fixtures\PluginTallkitTestCase;
use Illuminate\Support\ServiceProvider;
use PHPUnit\Framework\SkippedTest;

/**
 * Called as Testbench calls them, on test cases that don't run: one of the two sets is always skipped, and a skipped
 * test counts for nothing.
 *
 * @return array{0: bool, 1: list<string>, 2: bool, 3: bool}
 */
function bundledViewsOf(TestCase $case): array
{
    return (function (): array {
        try {
            $this->setUpRendersBundledViews();
            $skipped = false;
        } catch (SkippedTest) {
            $skipped = true;
        }

        return [$this->usesTallkit(), $this->getPackageProviders(app()), $this->usesFixtureViews(), $skipped];
    })->call($case);
}

function tallkitIsInstalled(): bool
{
    return is_subclass_of('TALLKit\\TALLKitServiceProvider', ServiceProvider::class);
}

test('the tallkit views need tallkit', function () {
    [$usesTallkit, $providers, $usesFixtureViews, $skipped] = bundledViewsOf(new class('tallkit') extends PluginTallkitTestCase {});

    expect($usesTallkit)->toBeTrue()
        ->and($usesFixtureViews)->toBeFalse()
        ->and($providers)->toContain(GuardianServiceProvider::class)
        ->and(in_array('TALLKit\\TALLKitServiceProvider', $providers, true))->toBe(tallkitIsInstalled())
        ->and($skipped)->toBe(! tallkitIsInstalled());
});

test('the plain blade views are those without tallkit', function () {
    [$usesTallkit, $providers, $usesFixtureViews, $skipped] = bundledViewsOf(new class('blade') extends PluginBladeTestCase {});

    expect($usesTallkit)->toBeFalse()
        ->and($usesFixtureViews)->toBeFalse()
        ->and($providers)->not->toContain('TALLKit\\TALLKitServiceProvider')
        ->and($skipped)->toBe(tallkitIsInstalled());
});
