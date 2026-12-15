<?php

namespace Datalogix\Guardian\Exceptions;

use Exception;

abstract class GuardianException extends Exception
{
    /**
     * @param  array<int, string>  $items
     */
    protected static function listOf(array $items): string
    {
        return '['.implode('], [', $items).']';
    }
}
