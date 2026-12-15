<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Support\Requests\IpLocation;
use Datalogix\Guardian\Support\Requests\RequestOrigin;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use RuntimeException;

function requestFromTheIp(array $headers = []): void
{
    $request = Request::create('/', server: ['REMOTE_ADDR' => '203.0.113.7']);
    $request->headers->add($headers);
    app()->instance('request', $request);
}

test('there is none until the application tells how', function () {
    requestFromTheIp(['CF-IPCountry' => 'BR', 'CF-IPCity' => 'São Paulo']);

    expect(IpLocation::current())->toBeNull();
});

test('the headers of cloudflare give the city and the country', function () {
    IpLocation::useCloudflare();

    requestFromTheIp(['CF-IPCountry' => 'BR', 'CF-IPCity' => 'São Paulo']);
    expect(IpLocation::current())->toBe('São Paulo, BR');

    requestFromTheIp(['CF-IPCountry' => 'pt']);
    expect(IpLocation::current())->toBe('PT');

    requestFromTheIp(['CF-IPCountry' => 'XX']);
    expect(IpLocation::current())->toBeNull();

    requestFromTheIp();
    expect(IpLocation::current())->toBeNull();
});

test('a closure of the application tells it', function () {
    IpLocation::using(fn (string $ip): string => "Somewhere near {$ip}");
    requestFromTheIp();

    expect(IpLocation::current())->toBe('Somewhere near 203.0.113.7');
});

it('is looked up once per request', function () {
    $lookups = 0;
    IpLocation::using(function () use (&$lookups): string {
        $lookups++;

        return 'Somewhere';
    });
    requestFromTheIp();

    IpLocation::current();
    IpLocation::current();

    expect($lookups)->toBe(1);
});

test('a failing closure gives none and is reported', function () {
    $exception = new RuntimeException('The service is down.');
    IpLocation::using(fn (): never => throw $exception);
    requestFromTheIp();
    $reported = [];
    $this->app->make(ExceptionHandler::class)->reportable(function (RuntimeException $given) use (&$reported): void {
        $reported[] = $given;
    });

    expect(IpLocation::current())->toBeNull()
        ->and($reported)->toBe([$exception]);
});

test('a location that is not valid utf8 is kept valid', function () {
    IpLocation::using(fn (): string => "S\xe3o Paulo, BR");
    requestFromTheIp();

    expect(mb_check_encoding(IpLocation::current(), 'UTF-8'))->toBeTrue();
});

test('the console has none', function () {
    IpLocation::using(fn (): string => 'Somewhere');
    requestFromTheIp();
    RequestOrigin::markAsConsole(request());

    expect(IpLocation::current())->toBeNull();
});

test('tor and a blank city of cloudflare', function () {
    IpLocation::useCloudflare();

    requestFromTheIp(['CF-IPCountry' => 'T1', 'CF-IPCity' => 'Somewhere']);
    expect(IpLocation::current())->toBeNull();

    requestFromTheIp(['CF-IPCountry' => 'BR', 'CF-IPCity' => '  ']);
    expect(IpLocation::current())->toBe('BR');
});

test('a long location is cut', function () {
    IpLocation::using(fn (): string => str_repeat('a', IpLocation::MAX_LENGTH + 10));
    requestFromTheIp();

    expect(IpLocation::current())->toBe(str_repeat('a', IpLocation::MAX_LENGTH));
});

test('no location is looked up once per request too', function () {
    $lookups = 0;
    IpLocation::using(function () use (&$lookups): null {
        $lookups++;

        return null;
    });
    requestFromTheIp();

    IpLocation::current();
    IpLocation::current();

    expect($lookups)->toBe(1);
});

test('a blank location is none', function () {
    IpLocation::using(fn (): string => '   ');
    requestFromTheIp();

    expect(IpLocation::current())->toBeNull();
});
