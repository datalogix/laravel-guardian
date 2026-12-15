<?php

namespace Datalogix\Guardian\Testing\Fixtures\Plugins;

use Datalogix\Guardian\AbstractPlugin;
use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\Features\DashboardFeature;
use Datalogix\Guardian\Testing\Fixtures\Inertia\DashboardController;
use Datalogix\Guardian\Testing\Fixtures\Livewire\Dashboard;

/**
 * A page of a logged-in user, listed among the others at `order` 10, with the logged-in layout.
 */
class DashboardPlugin extends AbstractPlugin
{
    public function getId(): string
    {
        return 'dashboard';
    }

    protected function setUp(Fortress $fortress): void
    {
        Guardian::registerPages(Framework::Livewire, ['dashboard' => Dashboard::class]);
        Guardian::registerPages(Framework::Inertia, ['dashboard' => DashboardController::class]);

        $fortress->feature(DashboardFeature::class)->authenticatedPage('dashboard', 'Dashboard', order: 10);
        $fortress->getFeature(DashboardFeature::class)->configure();
    }
}
