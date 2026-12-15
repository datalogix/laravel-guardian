<?php

namespace Datalogix\Guardian\Testing\Concerns;

use PHPUnit\Framework\Attributes\DataProvider;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Checks the lines of a package's Inertia pages, Livewire views and PHP code against its translations, and that each
 * translation keeps the placeholders and the number of plural forms of its line, without booting Laravel, so it fits
 * a plain PHPUnit test in tests/Unit.
 */
trait ChecksPageTranslations
{
    /**
     * The root of the package: its translations in resources/lang, its pages in resources/js, its views in
     * resources/views, its code in src and the lines its server sends in resources/lines.json, unless the methods
     * below say otherwise.
     */
    abstract protected static function packagePath(): string;

    /**
     * Lines the pages must have: they guard the scan against a path that no longer matches anything.
     *
     * @return array<int, string>
     */
    abstract protected static function knownPageLines(): array;

    /**
     * Lines the views must have, like those of the pages.
     *
     * @return array<int, string>
     */
    abstract protected static function knownViewLines(): array;

    /**
     * Lines the PHP code must have, like those of the pages.
     *
     * @return array<int, string>
     */
    abstract protected static function knownPhpLines(): array;

    protected static function langPath(): string
    {
        return static::packagePath().'/resources/lang';
    }

    protected static function pagesPath(): string
    {
        return static::packagePath().'/resources/js';
    }

    protected static function linesFilePath(): string
    {
        return static::packagePath().'/resources/lines.json';
    }

    protected static function viewsPath(): string
    {
        return static::packagePath().'/resources/views';
    }

    protected static function phpPath(): string
    {
        return static::packagePath().'/src';
    }

    /**
     * @return list<array{0: string}>
     */
    public static function locales(): array
    {
        return array_map(fn (string $path): array => [basename($path, '.json')], glob(static::langPath().'/*.json') ?: []);
    }

    /**
     * @return array<string, string>
     */
    protected static function translationsOf(string $locale): array
    {
        return json_decode(file_get_contents(static::langPath()."/{$locale}.json"), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * The lines the Inertia pages pass to t(), for both stacks.
     *
     * @return array<int, string>
     */
    protected static function pageLines(): array
    {
        $lines = [];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(static::pagesPath())) as $file) {
            if (! preg_match('/\.(vue|tsx|ts)$/', $file->getFilename())) {
                continue;
            }

            // Comments hold examples, not lines of the page.
            $source = preg_replace(['#/\*.*?\*/#s', '#^\s*//.*$#m'], '', file_get_contents($file->getPathname()));

            // Quoted, or a template literal without a ${} in it, also on the next line when Prettier breaks a long
            // call.
            preg_match_all('/\bt\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)"|`((?:[^`\\\\$]|\\\\.|\$(?!\{))*)`)/', $source, $matches, PREG_SET_ORDER);

            foreach ($matches as $match) {
                $lines[] = stripslashes(($match[3] ?? '') ?: (($match[2] ?? '') ?: $match[1]));
            }
        }

        $lines = array_values(array_unique($lines));
        sort($lines);

        return $lines;
    }

    /**
     * The lines the Livewire views pass to __(), in every view under viewsPath().
     *
     * @return array<int, string>
     */
    protected static function viewLines(): array
    {
        if (! is_dir(static::viewsPath())) {
            return [];
        }

        $lines = [];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(static::viewsPath())) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            preg_match_all('/\b__\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)")/', file_get_contents($file->getPathname()), $matches, PREG_SET_ORDER);

            foreach ($matches as $match) {
                $lines[] = stripslashes(($match[2] ?? '') ?: $match[1]);
            }
        }

        $lines = array_values(array_unique($lines));
        sort($lines);

        return $lines;
    }

    /**
     * The lines the PHP code passes to __(), trans_choice() or Status::flash() as they are written: a line
     * chosen at runtime is found only when each choice is written in one of those calls.
     *
     * @return array<int, string>
     */
    protected static function phpLines(): array
    {
        $lines = [];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(static::phpPath())) as $file) {
            if (! str_ends_with($file->getFilename(), '.php') || str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            preg_match_all('/(?:\b__|\btrans_choice|Status::flash)\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)")/', file_get_contents($file->getPathname()), $matches, PREG_SET_ORDER);

            foreach ($matches as $match) {
                $lines[] = stripslashes(($match[2] ?? '') ?: $match[1]);
            }
        }

        // Keys of Laravel's own files, like `auth.throttle`, are the language packs' to translate.
        $lines = array_filter($lines, fn (string $line): bool => ! preg_match('/^[a-z_-]+(\.[a-z_-]+)+$/', $line));

        $lines = array_values(array_unique($lines));
        sort($lines);

        return $lines;
    }

    /**
     * A package without Inertia pages, Livewire views or PHP code has nothing of them to check.
     */
    protected function skipWithout(string $path, string $contents): void
    {
        if (! is_dir($path)) {
            $this->markTestSkipped("No {$contents} in [{$path}].");
        }
    }

    #[DataProvider('locales')]
    public function test_every_line_of_the_pages_is_translated(string $locale): void
    {
        $this->skipWithout(static::pagesPath(), 'Inertia pages');

        $missing = array_values(array_diff(static::pageLines(), array_keys(static::translationsOf($locale))));

        $this->assertSame([], $missing, "Lines of the Inertia pages without a [{$locale}] translation.");
    }

    #[DataProvider('locales')]
    public function test_every_line_of_the_views_is_translated(string $locale): void
    {
        $this->skipWithout(static::viewsPath(), 'Livewire views');

        $missing = array_values(array_diff(static::viewLines(), array_keys(static::translationsOf($locale))));

        $this->assertSame([], $missing, "Lines of the Livewire views without a [{$locale}] translation.");
    }

    #[DataProvider('locales')]
    public function test_every_line_of_the_php_code_is_translated(string $locale): void
    {
        $this->skipWithout(static::phpPath(), 'PHP code');

        $missing = array_values(array_diff(static::phpLines(), array_keys(static::translationsOf($locale))));

        $this->assertSame([], $missing, "Lines of the PHP code without a [{$locale}] translation.");
    }

    #[DataProvider('locales')]
    public function test_every_translation_keeps_the_placeholders_of_its_line(string $locale): void
    {
        $broken = [];

        foreach (static::translationsOf($locale) as $line => $translation) {
            preg_match_all('/:[A-Za-z_]+/', $line, $placeholders);

            foreach ($placeholders[0] as $placeholder) {
                if (! str_contains($translation, $placeholder)) {
                    $broken[] = "{$line} ({$placeholder})";
                }
            }
        }

        $this->assertSame([], $broken);
    }

    #[DataProvider('locales')]
    public function test_every_translation_keeps_the_plural_forms_of_its_line(string $locale): void
    {
        $broken = array_keys(array_filter(
            static::translationsOf($locale),
            fn (string $translation, string $line): bool => substr_count($translation, '|') !== substr_count($line, '|'),
            ARRAY_FILTER_USE_BOTH,
        ));

        $this->assertSame([], $broken, "Translations of [{$locale}] with another number of plural forms than their line.");
    }

    public function test_the_server_sends_exactly_the_lines_the_pages_show(): void
    {
        $this->skipWithout(static::pagesPath(), 'Inertia pages');

        $sent = json_decode(file_get_contents(static::linesFilePath()), true, flags: JSON_THROW_ON_ERROR);
        sort($sent);

        $file = str_replace(static::packagePath().'/', '', static::linesFilePath());

        $this->assertSame(static::pageLines(), $sent, "Update {$file} with the lines of the pages.");
    }

    public function test_the_pages_are_found(): void
    {
        $this->skipWithout(static::pagesPath(), 'Inertia pages');
        $this->assertNotEmpty(static::knownPageLines());

        foreach (static::knownPageLines() as $line) {
            $this->assertContains($line, static::pageLines());
        }
    }

    public function test_the_views_are_found(): void
    {
        $this->skipWithout(static::viewsPath(), 'Livewire views');
        $this->assertNotEmpty(static::knownViewLines());

        foreach (static::knownViewLines() as $line) {
            $this->assertContains($line, static::viewLines());
        }
    }

    public function test_the_php_lines_are_found(): void
    {
        $this->skipWithout(static::phpPath(), 'PHP code');
        $this->assertNotEmpty(static::knownPhpLines());

        foreach (static::knownPhpLines() as $line) {
            $this->assertContains($line, static::phpLines());
        }
    }
}
