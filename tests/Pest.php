<?php

use Datalogix\Guardian\Testing\Concerns\RendersBladeViews;
use Datalogix\Guardian\Testing\Concerns\RendersTallkitViews;
use Datalogix\Guardian\Testing\TestCase;
use Datalogix\Guardian\Tests\Feature\Framework\Inertia\InertiaTestCase;

// Every folder of Feature but Framework/Inertia: Pest binds a file to one base class only.
pest()->extend(TestCase::class)->in(
    'Feature/*.php',
    'Feature/Actions',
    'Feature/Auth',
    'Feature/Commands',
    'Feature/Concerns',
    'Feature/Enums',
    'Feature/Events',
    'Feature/Exceptions',
    'Feature/Features',
    'Feature/Framework/*.php',
    'Feature/Framework/Livewire',
    'Feature/Http',
    'Feature/Security',
    'Feature/Support',
    'Feature/Testing',
);
pest()->extend(InertiaTestCase::class)->group('inertia')->in('Feature/Framework/Inertia');
pest()->extend(TestCase::class)->use(RendersTallkitViews::class)->group('tallkit')->in('Tallkit');
pest()->extend(TestCase::class)->use(RendersBladeViews::class)->in('Blade');
