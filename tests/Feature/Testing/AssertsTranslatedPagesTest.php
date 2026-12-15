<?php

namespace Datalogix\Guardian\Tests\Feature\Testing;

use Closure;
use Datalogix\Guardian\Testing\Concerns\AssertsTranslatedPages;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\AssertionFailedError;

uses(AssertsTranslatedPages::class);

test('a page shows each line in both languages', function () {
    Route::get('/translated', fn (): string => __('Confirm your password').' | '.__(':browser on :platform', ['browser' => 'Firefox', 'platform' => 'Linux']).' | GitHub');

    $this->assertRendersInBothLanguages(fn () => $this->get('/translated'), [
        'Confirm your password',
        [':browser on :platform', ['browser' => 'Firefox', 'platform' => 'Linux']],
    ], ['GitHub']);

    expect(app()->getLocale())->toBe('en');
});

test('a line left in english fails', function () {
    Route::get('/untranslated', fn (): string => 'Not translated anywhere');

    expect(fn () => $this->assertRendersInBothLanguages(fn () => $this->get('/untranslated'), ['Not translated anywhere']))
        ->toThrow(AssertionFailedError::class, '[Not translated anywhere] has no Portuguese translation.');
});

// The page is a typed Closure, so Pest passes it as it is instead of calling it.
test('a page not fully translated fails', function (Closure $page, array $same) {
    Route::get('/page', $page);

    expect(fn () => $this->assertRendersInBothLanguages(fn () => $this->get('/page'), ['Confirm your password'], $same))
        ->toThrow(AssertionFailedError::class);
})->with([
    'an English line beside its translation' => [static fn () => __('Confirm your password').' | Confirm your password', []],
    'a line shown alike only in English' => [static fn () => __('Confirm your password').(app()->getLocale() === 'en' ? ' | GitHub' : ''), ['GitHub']],
    'a line missing in English' => [static fn () => app()->getLocale() === 'en' ? 'Nothing here' : __('Confirm your password'), []],
    'a page that is not ok' => [static fn () => response(__('Confirm your password'), 422), []],
    'a component not found' => [static fn () => __('Confirm your password').' | Unable to locate a class or view for component [card].', []],
]);
