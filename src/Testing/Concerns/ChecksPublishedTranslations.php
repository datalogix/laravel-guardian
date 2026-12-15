<?php

namespace Datalogix\Guardian\Testing\Concerns;

use Illuminate\Support\Facades\File;

/**
 * For a test of `Testing\TestCase` checking the translations a service provider registers with
 * `registerTranslations()` (or `registerPluginFiles()`).
 */
trait ChecksPublishedTranslations
{
    /**
     * For each `{locale}.json` of `$directory`: its lines are translated, and one published to `lang/vendor/{$name}`
     * wins over the bundled one while the others stay. The published files are deleted afterwards.
     */
    protected function assertPublishedTranslationsWin(string $name, string $directory): void
    {
        $published = $this->app->langPath('vendor/'.$name);

        try {
            foreach (File::glob($directory.'/*.json') as $file) {
                $locale = pathinfo($file, PATHINFO_FILENAME);
                /** @var array<string, string> $lines */
                $lines = json_decode(File::get($file), true, flags: JSON_THROW_ON_ERROR);

                $this->assertGreaterThanOrEqual(2, count($lines), "{$file} needs two lines to check.");

                [$changed, $kept] = array_slice(array_keys($lines), 0, 2);

                File::ensureDirectoryExists($published);
                File::put("{$published}/{$locale}.json", json_encode([$changed => "Published: {$lines[$changed]}"], JSON_THROW_ON_ERROR));

                $this->assertSame("Published: {$lines[$changed]}", __($changed, [], $locale));
                $this->assertSame($lines[$kept], __($kept, [], $locale));
            }
        } finally {
            File::deleteDirectory($published);
        }
    }
}
