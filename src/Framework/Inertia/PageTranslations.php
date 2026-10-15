<?php

namespace Datalogix\Guardian\Framework\Inertia;

class PageTranslations
{
    /**
     * JSON files of lines, read only when a page is shown, and lines.
     *
     * @var array<int, string|array<int, string>>
     */
    protected array $sources = [__DIR__.'/resources/lines.json'];

    /**
     * @var array<int, string>|null
     */
    protected ?array $lines = null;

    /**
     * @param  string|array<int, string>  $lines  A JSON file of lines, or the lines.
     */
    public function addLines(string|array $lines): void
    {
        $this->sources[] = $lines;
        $this->lines = null;
    }

    /**
     * @return array<string, string>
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
            fn (string|array $source) => is_string($source) ? json_decode(file_get_contents($source), true) : $source,
            $this->sources,
        ))));
    }
}
