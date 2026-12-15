<?php

namespace Datalogix\Guardian\Testing\Concerns;

use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

trait AssertsTranslatedPages
{
    /**
     * The page in English, then in Portuguese, where each line must be translated and shown.
     * A line is its text, or its key with the replacements: `['Continue with :provider', ['provider' => 'GitHub']]`.
     *
     * `$untranslatedLines` are shown alike in both, like the names of providers.
     *
     * @param  callable(): TestResponse<Response>  $request
     * @param  array<int, string|array{0: string, 1: array<string, string>}>  $lines
     * @param  array<int, string>  $untranslatedLines
     */
    protected function assertRendersInBothLanguages(callable $request, array $lines, array $untranslatedLines = []): void
    {
        $this->assertRendersLines($request(), [...array_map(fn (string|array $line) => $this->translatedLine($line, 'en'), $lines), ...$untranslatedLines]);

        $locale = app()->getLocale();
        app()->setLocale('pt_BR');

        try {
            $response = $request();
        } finally {
            app()->setLocale($locale);
        }

        foreach ($lines as $line) {
            $english = $this->translatedLine($line, 'en');
            $portuguese = $this->translatedLine($line, 'pt_BR');

            $this->assertNotSame($english, $portuguese, "[{$english}] has no Portuguese translation.");
            $response->assertDontSee($english);
        }

        $this->assertRendersLines($response, [...array_map(fn (string|array $line) => $this->translatedLine($line, 'pt_BR'), $lines), ...$untranslatedLines]);
    }

    /**
     * @param  TestResponse<Response>  $response
     * @param  array<int, string>  $lines
     */
    protected function assertRendersLines(TestResponse $response, array $lines): void
    {
        $response->assertOk()->assertDontSee('Unable to locate a class or view for component');

        foreach ($lines as $line) {
            $response->assertSee($line);
        }
    }

    /**
     * @param  string|array{0: string, 1: array<string, string>}  $line
     */
    protected function translatedLine(string|array $line, string $locale): string
    {
        [$key, $replace] = is_array($line) ? $line : [$line, []];

        return __($key, $replace, $locale);
    }
}
