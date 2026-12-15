<?php

namespace Datalogix\Guardian\Tests\Blade;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;

pest()->group('livewire');

beforeEach(function () {
    // What the web middleware shares with the views of a request.
    View::share('errors', new ViewErrorBag);
});

function devices(array $items, string $attributes = 'revoke="logout"'): string
{
    return Blade::render("<x-guardian::devices :items=\"\$items\" {$attributes} />", ['items' => $items]);
}

function device(array $item = []): array
{
    return [
        'id' => 7,
        'name' => 'Chrome on macOS',
        'ip_address' => '10.0.0.1',
        'last_active_at' => '2026-01-01T10:00:00+00:00',
        ...$item,
    ];
}

test('devices render nothing without items', function () {
    expect(trim(devices([])))->toBe('');
});

test('devices give the id to the action as JavaScript', function () {
    expect(devices([device()]))->toContain('wire:click="logout(7)"');
    expect(devices([device(['id' => '9b2f-4c1a'])]))->toContain('wire:click="logout(\'9b2f-4c1a\')"');
});

test('devices name the device of each button for screen readers', function () {
    expect(devices([device()]))->toMatch('#Log out\s*<span class="sr-only">Chrome on macOS</span>#');
});

test('devices key each item by its id', function () {
    $html = devices([device(), device(['id' => 8])]);

    expect($html)->toContain('wire:key="device-7"');
    expect($html)->toContain('wire:key="device-8"');
});

test('devices have no button for the current one', function () {
    $html = devices([device(['current' => true])]);

    expect($html)->toContain(__('This device'));
    expect($html)->not->toContain('wire:click');
});

test('devices revoke all only with more than one', function () {
    $attributes = 'revoke="logout" revoke-all="logoutOthers"';

    expect(devices([device()], $attributes))->not->toContain('logoutOthers');

    $html = devices([device(), device(['id' => 8])], $attributes);

    expect($html)->toContain('wire:click="logoutOthers"');
    expect($html)->toContain(__('Log out of the other devices'));
});

test('devices escape what the browser and the location say', function () {
    $html = devices([device(['name' => '<script>alert(1)</script>', 'location' => '<b>Recife</b>'])]);

    expect($html)->not->toContain('<script>alert(1)</script>');
    expect($html)->not->toContain('<b>Recife</b>');
    expect($html)->toContain('&lt;script&gt;');
});

test('devices separate the login from the last address only when both are there', function () {
    $moved = ['last_ip_address' => '10.0.0.2'];
    $authenticated = ['logged_in_at' => '2026-01-01T09:00:00+00:00'];

    expect(devices([device($moved)]))->toMatch('#<p class="text-xs[^"]*">\s*Last active from 10\.0\.0\.2#');
    expect(devices([device([...$moved, ...$authenticated])]))->toMatch('#</time>\s*·\s*Last active from 10\.0\.0\.2#');
    expect(devices([device($authenticated)]))->toContain('datetime="2026-01-01T09:00:00+00:00"');
});

test('devices separate the address from the location', function () {
    $text = fn (array $item): ?string => preg_replace('/\s+/', ' ', strip_tags(devices([device($item)])));

    expect($text(['location' => 'Recife']))->toContain('10.0.0.1 · Recife · ');
    expect($text([]))->toContain('10.0.0.1 · ');
    expect($text([]))->not->toContain('10.0.0.1 · ·');
});

test('devices tell their dates as ISO 8601 and in full on hover', function (string|Carbon $date) {
    $html = devices([device(['last_active_at' => $date, 'logged_in_at' => $date])]);
    $title = 'title="'.e(Date::parse('2026-01-01T10:00:00+00:00')->isoFormat('LLL')).'"';

    expect(substr_count($html, 'datetime="2026-01-01T10:00:00+00:00"'))->toBe(2);
    expect(substr_count($html, $title))->toBe(2);
})->with([
    'a string' => ['2026-01-01T10:00:00+00:00'],
    // Made once the application has booted, as the Date facade needs it.
    'a date' => [fn () => Date::parse('2026-01-01 10:00:00', 'UTC')],
]);

test('devices tell what is known of each one', function () {
    $html = devices([device(['name' => null, 'remembered' => true, 'last_active_at' => null])]);

    expect($html)->toContain(__('Unknown device'));
    expect($html)->toContain(__('Remembered'));
    expect($html)->toContain(__('Never used'));
    expect(devices([device()]))->not->toContain(__('Remembered'));
});

test('devices take the labels and the confirmations they are given', function () {
    $items = [device(['remembered' => true]), device(['id' => 8])];
    $html = devices($items, 'revoke="logout" revoke-all="logoutOthers" revoke-label="End session" revoke-all-label="End the others" revoke-confirm="End it?" revoke-all-confirm="End them all?" remembered-label="Trusted"');

    expect($html)->toContain('wire:confirm="End it?"');
    expect($html)->toContain('wire:confirm="End them all?"');
    expect($html)->toContain('End session');
    expect($html)->toContain('End the others');
    expect($html)->toContain('Trusted');
    expect($html)->not->toContain(__('Log out'));
    expect($html)->not->toContain(__('Remembered'));
    expect(devices($items, 'revoke="logout" revoke-all="logoutOthers"'))->not->toContain('wire:confirm');
});

test('devices tell what is unknown of where each one is', function () {
    $html = devices([device(['name' => null, 'ip_address' => null])]);

    expect($html)->toContain(__('Unknown IP'));
    expect($html)->toContain('<span class="sr-only">'.__('Unknown device').'</span>');
});

test('devices tell the login and where each one was last active', function () {
    $this->travelTo(Date::parse('2026-01-01 12:00:00', 'UTC'));

    $text = preg_replace('/\s+/', ' ', strip_tags(devices([device([
        'logged_in_at' => '2026-01-01T09:00:00+00:00',
        'last_ip_address' => '10.0.0.2',
        'last_location' => 'Olinda',
    ])])));

    expect($text)->toContain(__('Logged in :time', ['time' => '3 hours ago']));
    expect($text)->toContain(__('Last active from :ip', ['ip' => '10.0.0.2 · Olinda']));
});

test('devices disable their buttons during a request', function () {
    expect(devices([device()]))->toMatch('#wire:click="logout\(7\)"[^>]*wire:loading\.attr="disabled"#');
});
