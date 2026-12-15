<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Concerns\FakesRunningInConsole;

uses(FakesRunningInConsole::class);

test('without a request it is the given default', function () {
    $this->runningInConsole(true);

    expect(Guardian::getCurrentDomain('app.example.com'))->toBe('app.example.com');
    expect(Guardian::getCurrentDomain())->toBeNull();
});

test('with a request it is the host of the request', function () {
    $this->runningInConsole(false);

    expect(Guardian::getCurrentDomain('app.example.com'))->toBe('localhost');
});

test('a domain set for the request comes first', function () {
    Guardian::setCurrentDomain('www.example.com');

    expect(Guardian::getCurrentDomain('app.example.com'))->toBe('www.example.com');
});

test('an empty domain set for the request is ignored', function () {
    $this->runningInConsole(true);
    Guardian::setCurrentDomain('');

    expect(Guardian::getCurrentDomain('app.example.com'))->toBe('app.example.com');
});
