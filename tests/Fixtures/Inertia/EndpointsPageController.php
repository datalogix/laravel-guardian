<?php

namespace Datalogix\Guardian\Tests\Fixtures\Inertia;

use Datalogix\Guardian\Framework\Inertia\Controllers\PageController;

/**
 * A page with endpoints of its own, one taking a constrained parameter.
 */
class EndpointsPageController extends PageController
{
    protected static function page(): string
    {
        return 'confirm-password';
    }

    public static function endpoints(): array
    {
        return [
            'destroy-all' => ['delete', '', 'destroyAll'],
            'destroy' => ['delete', '/{item}', 'destroy', ['item' => '[0-9]+']],
        ];
    }

    public function destroyAll(): void {}

    public function destroy(): void {}
}
