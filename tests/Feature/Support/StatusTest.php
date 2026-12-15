<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Support\Status;
use Datalogix\Guardian\Tests\Concerns\SkipsWithTallkit;

uses(SkipsWithTallkit::class);

it('flashes a status message by default', function () {
    $this->skipWithTallkit();

    Status::flash('Something happened');

    expect(session('status'))->toBe('Something happened');
});

it('fills in the placeholders', function () {
    $this->skipWithTallkit();

    Status::flash('Hello :name', replace: ['name' => 'Ana']);

    expect(session('status'))->toBe('Hello Ana');
});
