<?php

namespace Datalogix\Guardian\Contracts;

use Datalogix\Guardian\Fortress;

/**
 * Keeps some users out of a fortress: refused, they can't log in or register there, and get a 403 on its logged-in
 * pages. Without it, every user of the model is let in.
 */
interface FortressUser
{
    /**
     * Called on every logged-in request, and for each fortress when looking for those of a user (e-mail links, a new
     * password, the paused logins, or a plugin, like its known devices): keep it to the model's attributes, without
     * queries.
     */
    public function canAccessFortress(Fortress $fortress): bool;
}
