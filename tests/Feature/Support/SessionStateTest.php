<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Support\Session\SessionState;

beforeEach(function () {
    $this->state = new SessionState;
});

test('start keeps when the state started', function () {
    $this->travelTo(now()->startOfSecond());

    $state = $this->state->start('guardian.key', ['foo' => 'bar']);

    expect($state)->toBe(['foo' => 'bar', 'started_at' => now()->timestamp])
        ->and($this->state->get('guardian.key'))->toBe($state);

    $this->travel(61)->seconds();

    expect($this->state->getUnexpired('guardian.key', 60))->toBeNull();
});

test('get returns null when missing', function () {
    expect($this->state->get('guardian.missing'))->toBeNull();
});

test('get unexpired returns the state when the ttl is disabled', function () {
    $this->freezeSecond();
    $this->state->put('guardian.key', ['started_at' => now()->subDay()->timestamp]);

    $state = ['started_at' => now()->subDay()->timestamp];

    expect($this->state->getUnexpired('guardian.key', false))->toBe($state)
        ->and($this->state->getUnexpired('guardian.key', null))->toBe($state)
        ->and($this->state->getUnexpired('guardian.key', 0))->toBe($state);
});

test('get unexpired returns null when expired', function () {
    $this->state->put('guardian.key', ['started_at' => now()->subMinutes(10)->timestamp]);

    expect($this->state->getUnexpired('guardian.key', 60))->toBeNull()
        ->and($this->state->get('guardian.key'))->toBeNull('Expired state should also be forgotten.');
});

test('get unexpired treats a missing started at as expired', function () {
    $this->state->put('guardian.key', ['foo' => 'bar']);

    expect($this->state->getUnexpired('guardian.key', 60))->toBeNull();
});

test('a state lives until the last second of its time to live', function () {
    $this->freezeSecond();
    $this->state->start('guardian.key');

    $this->travel(60)->seconds();
    expect($this->state->getUnexpired('guardian.key', 60))->not->toBeNull();

    $this->travel(1)->seconds();
    expect($this->state->getUnexpired('guardian.key', 60))->toBeNull();
});

test('an empty state is none', function () {
    $this->state->put('guardian.key', []);

    expect($this->state->getUnexpired('guardian.key', null))->toBeNull();
});
