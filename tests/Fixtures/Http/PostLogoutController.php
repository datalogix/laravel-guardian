<?php

namespace Datalogix\Guardian\Tests\Fixtures\Http;

use Datalogix\Guardian\Http\Controllers\LogoutController;

/**
 * The example of the docs: overrides __invoke() without a return type, which the bundled controller must allow.
 */
class PostLogoutController extends LogoutController
{
    public function __invoke()
    {
        abort_unless(request()->isMethod('post'), 405);

        return parent::__invoke();
    }
}
