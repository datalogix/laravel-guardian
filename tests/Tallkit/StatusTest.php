<?php

namespace Datalogix\Guardian\Tests\Tallkit;

use Datalogix\Guardian\Support\Status;
use Illuminate\Support\Arr;

pest()->group('livewire');

test('tallkit flashes the alert in the status with its type', function () {
    // tallkit alerts only once the session has started, as it has on a request.
    $this->withSession([]);

    Status::flash('Hello', 'success');

    expect(Arr::only(session('status'), ['message', 'type']))->toBe(['message' => 'Hello', 'type' => 'success']);
    expect(session('_flash.new'))->toContain('status');
    expect(session('status_type'))->toBeNull();
});
