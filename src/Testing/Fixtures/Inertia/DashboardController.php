<?php

namespace Datalogix\Guardian\Testing\Fixtures\Inertia;

use Datalogix\Guardian\Framework\Inertia\Controllers\PageController;

class DashboardController extends PageController
{
    protected static function page(): string
    {
        return 'dashboard';
    }

    /**
     * A page without a form: nothing to post to.
     */
    public static function endpoints(): array
    {
        return [];
    }
}
