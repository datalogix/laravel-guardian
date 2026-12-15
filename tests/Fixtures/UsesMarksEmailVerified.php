<?php

namespace Datalogix\Guardian\Tests\Fixtures;

use Datalogix\Guardian\Actions\Concerns\MarksEmailVerified;

/**
 * The core does not use the trait itself, only plugins: PHPStan analyses it through this class.
 */
class UsesMarksEmailVerified
{
    use MarksEmailVerified;
}
