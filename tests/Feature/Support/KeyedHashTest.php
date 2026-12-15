<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Support\Security\KeyedHash;
use Illuminate\Encryption\MissingAppKeyException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;

it('needs an app key', function () {
    config(['app.key' => '']);

    expect(fn (): string => KeyedHash::make('secret'))->toThrow(MissingAppKeyException::class);
});

it('is an hmac with a key derived from the app key', function () {
    expect(KeyedHash::make('value'))->toBe(hash_hmac('sha256', 'value', hash_hkdf('sha256', (string) config('app.key'), 0, 'guardian-keyed-hash')));
});

test('the hash of a url is not its signature', function () {
    Route::get('keyed-hash-test', fn (): string => 'ok')->name('keyed-hash-test');

    parse_str((string) parse_url(URL::signedRoute('keyed-hash-test'), PHP_URL_QUERY), $query);

    expect($query['signature'])->toBeString()
        ->not->toBe(KeyedHash::make(URL::route('keyed-hash-test')))
        ->toBe(hash_hmac('sha256', URL::route('keyed-hash-test'), (string) config('app.key')));
});

it('checks a value', function () {
    $hash = KeyedHash::make('value');

    expect(KeyedHash::check('value', $hash))->toBeTrue()
        ->and(KeyedHash::check('other', $hash))->toBeFalse();
});

test('a hash made before the key was rotated is still checked', function () {
    $hash = KeyedHash::make('value');

    config(['app.previous_keys' => [config('app.key')], 'app.key' => 'base64:'.base64_encode(random_bytes(32))]);

    expect(KeyedHash::make('value'))->not->toBe($hash)
        ->and(KeyedHash::check('value', $hash))->toBeTrue()
        ->and(KeyedHash::makeAll('value'))->toBe([KeyedHash::make('value'), $hash]);
});

test('a hash of a key no longer kept fails', function () {
    $hash = KeyedHash::make('value');

    config(['app.previous_keys' => ['', null], 'app.key' => 'base64:'.base64_encode(random_bytes(32))]);

    expect(KeyedHash::check('value', $hash))->toBeFalse()
        ->and(KeyedHash::makeAll('value'))->toHaveCount(1);
});

test('the current key among the previous ones hashes once', function () {
    config(['app.previous_keys' => [config('app.key')]]);

    expect(KeyedHash::makeAll('value'))->toBe([KeyedHash::make('value')]);
});
