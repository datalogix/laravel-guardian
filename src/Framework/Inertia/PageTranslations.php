<?php

namespace Datalogix\Guardian\Framework\Inertia;

use Datalogix\Guardian\Exceptions\FrameworkConfigurationException;
use Illuminate\Translation\FileLoader;

/**
 * The lines of the Inertia pages, with their translations: a plugin or the application adds its lines with
 * `Guardian::registerPageLines()`.
 */
class PageTranslations
{
    /**
     * JSON files of lines (read only when a page is shown) or lists of lines.
     *
     * @var array<int, string|array<int, string>>
     */
    protected array $sources = [__DIR__.'/resources/lines.json'];

    /**
     * @var array<int, string>|null
     */
    protected ?array $lines = null;

    /**
     * @var array<string, string>
     */
    protected array $versions = [];

    /**
     * @param  string|array<int, string>  $lines  A JSON file of lines, or the lines.
     *
     * @throws FrameworkConfigurationException When `$lines` is the path of no file.
     */
    public function addLines(string|array $lines): void
    {
        // Here, by the plugin or the application registering it, not on every page once deployed.
        if (is_string($lines) && ! is_file($lines)) {
            throw FrameworkConfigurationException::missingLinesFile($lines);
        }

        $this->sources[] = $lines;
        $this->lines = null;
        $this->versions = [];
    }

    /**
     * Changes with the lines and the JSON translation files of the language, so the browsers that keep the
     * lines of a language get them again after a deploy changes them.
     */
    public function version(string $locale): string
    {
        return $this->versions[$locale] ??= hash('xxh128', serialize(array_map(
            // Time and size tell a deploy apart without reading every file on each page.
            fn (string|array $source): string|array|null => is_string($source) ? (is_file($source) ? filemtime($source).'-'.filesize($source) : null) : $source,
            [...$this->sources, ...$this->translationFiles($locale)],
        )));
    }

    /**
     * Where the translator reads the JSON lines of the language and of the fallback one from.
     *
     * @return array<int, string>
     */
    protected function translationFiles(string $locale): array
    {
        $translator = app('translator');
        $loader = $translator->getLoader();
        $directories = $loader instanceof FileLoader ? [...$loader->jsonPaths(), ...$loader->paths()] : [];
        $files = [];

        foreach (array_unique([$locale, $translator->getFallback()]) as $language) {
            foreach ($directories as $directory) {
                $files[] = "{$directory}/{$language}.json";
            }
        }

        return $files;
    }

    /**
     * The translations of the lines in the current language, by line: the untranslated ones are left out.
     *
     * @return array<string, string>
     *
     * @throws FrameworkConfigurationException When a file of lines is not a JSON list of strings.
     */
    public function all(): array
    {
        $translations = [];

        foreach ($this->lines() as $line) {
            $translation = __($line);

            if (is_string($translation) && $translation !== $line) {
                $translations[$line] = $translation;
            }
        }

        return $translations;
    }

    /**
     * @return array<int, string>
     */
    protected function lines(): array
    {
        return $this->lines ??= array_values(array_unique(array_merge(...array_map(
            fn (string|array $source): array => is_string($source) ? $this->readLines($source) : $source,
            $this->sources,
        ))));
    }

    /**
     * @return array<int, string>
     */
    protected function readLines(string $file): array
    {
        $lines = json_decode((string) file_get_contents($file), true);

        if (! is_array($lines) || ! array_is_list($lines) || array_filter($lines, fn (mixed $line): bool => ! is_string($line)) !== []) {
            throw FrameworkConfigurationException::invalidLinesFile($file);
        }

        return $lines;
    }
}
