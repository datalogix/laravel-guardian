<?php

namespace Datalogix\Guardian\Support\Requests;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Where the request comes from, like "São Paulo, BR", kept with the sessions and the account activity. None
 * until the application says how to tell it: the headers of Cloudflare, which anyone could send to a site not
 * behind it, or a closure of its own.
 */
class IpLocation
{
    /**
     * The length of the `location` columns the plugins keep it in.
     */
    public const MAX_LENGTH = 120;

    public const REQUEST_ATTRIBUTE = 'guardian.ip-location';

    protected static ?Closure $resolver = null;

    /**
     * @param  (Closure(string $ip, Request $request): ?string)|null  $resolver
     */
    public static function using(?Closure $resolver): void
    {
        static::$resolver = $resolver;
    }

    /**
     * The city and the country Cloudflare adds to each request: the city with its "Add visitor location
     * headers" managed transform on, the country alone otherwise.
     */
    public static function useCloudflare(): void
    {
        static::using(function (string $ip, Request $request) {
            $country = Str::upper((string) $request->header('CF-IPCountry'));
            $city = trim((string) $request->header('CF-IPCity'));

            // Unknown, or Tor.
            if ($country === '' || in_array($country, ['XX', 'T1'], true)) {
                return null;
            }

            return $city !== '' ? "{$city}, {$country}" : $country;
        });
    }

    /**
     * Of the current request, cleaned and cut to `MAX_LENGTH`, once per request: none on the console, in a queue,
     * without a way to tell it, or when the resolver gives nothing or throws (the exception is reported).
     */
    public static function current(): ?string
    {
        $ip = RequestOrigin::ip();

        if (! static::$resolver instanceof Closure || $ip === null) {
            return null;
        }

        // Once per request: a resolver may look it up over the network.
        $request = request();

        if (! $request->attributes->has(static::REQUEST_ATTRIBUTE)) {
            $location = rescue(fn () => (static::$resolver)($ip, $request));

            $request->attributes->set(static::REQUEST_ATTRIBUTE, filled($location) ? RequestOrigin::clean((string) $location, static::MAX_LENGTH) : null);
        }

        return $request->attributes->get(static::REQUEST_ATTRIBUTE);
    }
}
