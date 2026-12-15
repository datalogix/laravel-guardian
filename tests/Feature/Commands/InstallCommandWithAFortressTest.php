<?php

namespace Datalogix\Guardian\Tests\Feature\Commands;

test('it does not register a second default fortress', function () {
    $this->artisan('guardian:install', ['--preset' => 'basic', '--stack' => 'livewire'])
        ->expectsOutputToContain('A fortress is registered already')
        ->assertFailed();
});
