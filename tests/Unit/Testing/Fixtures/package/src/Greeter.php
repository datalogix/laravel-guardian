<?php

namespace Datalogix\Guardian\Tests\Unit\Testing\Fixtures\Package;

use Datalogix\Guardian\Support\Status;

class Greeter
{
    public function greet(string $name, int $count, bool $isBack): string
    {
        Status::flash("It's done", 'success');

        $message = $isBack ? __('Welcome back') : __('Hi, :name', ['name' => $name]);

        return $message.trans_choice('One visit|:count visits', $count).__($name).__('auth.cannot_access');
    }
}
