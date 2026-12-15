<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Support\Security\DummyHash;
use Illuminate\Cache\Events\RetrievingKey;
use Illuminate\Cache\Events\WritingKey;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Mockery;

test('running hashes once', function () {
    $hash = Mockery::mock(app('hash'));
    $hash->shouldReceive('make')->once()->passthru();
    $hash->shouldNotReceive('check');
    Hash::swap($hash);

    DummyHash::run();
});

test('the cache is not used', function () {
    Event::fake([RetrievingKey::class, WritingKey::class]);

    DummyHash::run();

    Event::assertNotDispatched(RetrievingKey::class);
    Event::assertNotDispatched(WritingKey::class);
});
