<?php

namespace Datalogix\Guardian\Testing\Fixtures\Actions;

use Datalogix\Guardian\Actions\Concerns\SavesNewPassword;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * A password change of an application or a plugin: what the plugins react to, without a page.
 */
class ChangePassword
{
    use SavesNewPassword;

    public function __invoke(Model&Authenticatable $user, string $password): void
    {
        $this->saveNewPassword($user, $password);
    }
}
