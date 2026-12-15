<?php

namespace Datalogix\Guardian\Testing\Fixtures;

use Illuminate\Database\Eloquent\Model;

/**
 * The users model of a fortress, on an `admins` connection the test configures: for what reads the model's
 * connection or table. It isn't Authenticatable, so it can't be logged in.
 */
class OtherConnectionAdmin extends Model
{
    protected $connection = 'admins';

    protected $table = 'admins';
}
