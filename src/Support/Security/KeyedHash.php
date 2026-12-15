<?php

namespace Datalogix\Guardian\Support\Security;

use Illuminate\Encryption\MissingAppKeyException;

/**
 * An HMAC with a key derived from the application key, for what is kept or sent instead of a value: a token, a code,
 * an owner. Checked with `app.previous_keys` too, so rotating the key does not break what was made before.
 */
class KeyedHash
{
    /**
     * @throws MissingAppKeyException When `app.key` is empty.
     */
    public static function make(string $value): string
    {
        return hash_hmac('sha256', $value, static::subkey(static::currentKey()));
    }

    /**
     * With the current key first, then with each previous one.
     *
     * @return non-empty-list<string>
     *
     * @throws MissingAppKeyException When `app.key` is empty.
     */
    public static function makeAll(string $value): array
    {
        return array_values(array_unique(array_map(
            fn (string $key): string => hash_hmac('sha256', $value, static::subkey($key)),
            [static::currentKey(), ...static::previousKeys()],
        )));
    }

    /**
     * Made with one key after the other, the current first: what was made with it, nearly everything, costs one HMAC.
     *
     * @throws MissingAppKeyException When `app.key` is empty.
     */
    public static function check(string $value, string $hash): bool
    {
        foreach ([static::currentKey(), ...static::previousKeys()] as $key) {
            if (hash_equals(hash_hmac('sha256', $value, static::subkey($key)), $hash)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Laravel signs URLs with an HMAC of the application key: with that key, the hash of a URL would be its signature.
     */
    protected static function subkey(string $key): string
    {
        return hash_hkdf('sha256', $key, 0, 'guardian-keyed-hash');
    }

    /**
     * Without one, a short code kept this way would be no harder to find than an unkeyed hash.
     */
    protected static function currentKey(): string
    {
        $key = (string) config('app.key');

        return $key !== '' ? $key : throw new MissingAppKeyException;
    }

    /**
     * @return list<string>
     */
    protected static function previousKeys(): array
    {
        return array_values(array_filter((array) config('app.previous_keys', []), fn ($key): bool => is_string($key) && $key !== ''));
    }
}
