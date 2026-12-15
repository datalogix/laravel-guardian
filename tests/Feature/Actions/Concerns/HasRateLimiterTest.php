<?php

namespace Datalogix\Guardian\Tests\Feature\Actions\Concerns;

use Datalogix\Guardian\Actions\Concerns\HasRateLimiter;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\Enums\CpfIdentifier;
use Datalogix\Guardian\Tests\Concerns\HasRateLimiterHarness;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Cache\RateLimiter as CacheRateLimiter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;

uses(HasRateLimiterHarness::class);

function fromIp(string $ip): void
{
    app('request')->server->set('REMOTE_ADDR', $ip);
}

test('nothing is counted without a limit', function (int|false|null $max) {
    expect($this->harness()->reserve('key', $max, fn (): string => 'locked out'))->toBeNull();
    expect(RateLimiter::attempts('key'))->toBe(0);
})->with(['false' => [false], 'zero' => [0], 'null' => [null]]);

test('the attempt past the limit dispatches laravels lockout and says it started it', function () {
    Event::fake([Lockout::class]);
    $harness = $this->harness();
    $started = [];

    for ($i = 0; $i < 4; $i++) {
        $harness->reserve('key', 2, function (int $seconds, bool $first) use (&$started): void {
            $started[] = $first;
        });
    }

    Event::assertDispatchedTimes(Lockout::class, 2);
    expect($started)->toBe([true, false]);
});

test('actions started before the others finish are held to the limit', function () {
    $harness = $this->harness();
    $ran = 0;

    // Each action starts the next one before finishing, like concurrent requests.
    $action = function () use (&$action, &$ran, $harness): void {
        $ran++;

        if ($ran < 20) {
            $harness->action($action, 3);
        }
    };

    $harness->action($action, 3);

    expect($ran)->toBe(3);
});

test('a successful action can clear its attempts', function () {
    $harness = $this->harness();

    $harness->action(fn (): string => 'done', 3, clearOnSuccess: true);

    expect(RateLimiter::attempts($harness->throttle('key')))->toBe(0);
});

test('a failed action keeps its attempt even when it clears on success', function () {
    $harness = $this->harness();

    try {
        $harness->action(fn (): never => throw new RuntimeException('wrong password'), 3, clearOnSuccess: true);
        $this->fail('The action did not fail.');
    } catch (RuntimeException) {
    }

    expect(RateLimiter::attempts($harness->throttle('key')))->toBe(1);
});

test('attempts are forgotten after their decay', function () {
    $harness = $this->harness();

    $harness->reserve('key', 1, fn (): string => 'locked out', decaySeconds: 30);
    expect($harness->reserve('key', 1, fn (): string => 'locked out', decaySeconds: 30))->toBe('locked out');

    $this->travel(31)->seconds();

    expect($harness->reserve('key', 1, fn (): string => 'locked out', decaySeconds: 30))->toBeNull();
});

test('clear is a no-op when throttling is disabled', function () {
    RateLimiter::hit('key');

    $this->harness()->clear('key', false);

    expect(RateLimiter::attempts('key'))->toBe(1);
});

test('a throttled action answers alike with or without a limit', function (int|false $max, ?string $returned, string|bool $answer) {
    expect($this->harness()->action(fn (): ?string => $returned, $max))->toBe($answer);
})->with([
    'nothing, without a limit' => [false, null, true],
    'nothing, with a limit' => [3, null, true],
    'a value, without a limit' => [false, 'done', 'done'],
    'a value, with a limit' => [3, 'done', 'done'],
]);

test('a throttled action counts within its own window', function () {
    $harness = $this->harness();

    $harness->action(fn (): null => null, 1, decaySeconds: 300);
    $this->travel(61)->seconds();

    expect($harness->action(fn (): null => null, 1, decaySeconds: 300))->toBe('locked out');
});

test('the throttle key tells clients apart by ip', function () {
    fromIp('10.0.0.1');
    $first = $this->harness()->throttle('someone@example.com');

    fromIp('10.0.0.2');
    $second = $this->harness()->throttle('someone@example.com');

    expect($second)->not->toBe($first);
});

test('a key that looks empty keeps a counter apart from the ip', function (string $key) {
    expect($this->harness()->throttle($key))->not->toBe($this->harness()->throttle());
})->with(['zero' => ['0'], 'empty' => ['']]);

test('each spelling of a login shares one counter', function () {
    $harness = $this->harness();

    expect($harness->throttle('Someone@Example.com'))->toBe($harness->throttle('someone@example.com'));
    expect($harness->throttle('José@example.com'))->toBe($harness->throttle('jose@example.com'));

    $harness->perIdentifier(fn (): null => null, 'someone@example.com', 1);

    expect($harness->perIdentifier(fn (): null => null, ' Someone@Example.com ', 1))->toBe('locked out');
});

test('the identifier is normalized by the throttled fortress, not the current one', function () {
    Guardian::registerIdentifiers(CpfIdentifier::class);

    $harness = new class
    {
        use HasRateLimiter;

        public function perIdentifier(mixed $identifier): mixed
        {
            return $this->throttlePerIdentifierAndIp(fn (): null => null, fn (): string => 'locked out', $identifier, 1);
        }

        protected function throttledFortress(): Fortress
        {
            return Fortress::make()->id('cpf')->identifierType(CpfIdentifier::Cpf);
        }
    };

    $harness->perIdentifier('123.456.789-09');

    expect($harness->perIdentifier('12345678909'))->toBe('locked out');
});

test('the throttle key can ignore the ip', function () {
    fromIp('10.0.0.1');
    $first = $this->harness()->throttle('someone@example.com', includeIp: false);

    fromIp('10.0.0.2');
    $second = $this->harness()->throttle('someone@example.com', includeIp: false);

    expect($second)->toBe($first);
});

test('the throttle key tells keys apart', function () {
    $harness = $this->harness();

    expect($harness->throttle('other@example.com'))->not->toBe($harness->throttle('someone@example.com'));
    expect($harness->throttle('someone@example.com'))->not->toBe($harness->throttle());
});

test('the attempts are counted on the configured cache store', function () {
    config([
        'cache.stores.guardian' => ['driver' => 'array'],
        'guardian.cache_store' => 'guardian',
    ]);

    $harness = $this->harness();

    $harness->reserve('key', 1, fn (): null => null);

    expect((new CacheRateLimiter(Cache::store('guardian')))->attempts('key'))->toBe(1);
    expect(RateLimiter::attempts('key'))->toBe(0);

    expect($harness->reserve('key', 1, fn (): string => 'locked'))->toBe('locked');

    $harness->clear('key', 1);

    expect((new CacheRateLimiter(Cache::store('guardian')))->attempts('key'))->toBe(0);
});
