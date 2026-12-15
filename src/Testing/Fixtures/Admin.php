<?php

namespace Datalogix\Guardian\Testing\Fixtures;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * The model of a second guard, which needs an `admins` table, a provider and a guard the test sets up.
 */
class Admin extends Authenticatable
{
    protected $table = 'admins';

    protected $guarded = [];
}
