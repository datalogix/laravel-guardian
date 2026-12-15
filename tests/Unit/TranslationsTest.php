<?php

namespace Datalogix\Guardian\Tests\Unit;

use Datalogix\Guardian\Actions\ForgotPassword;
use Datalogix\Guardian\Exceptions\Concerns\HasRateLimitedMessage;
use Datalogix\Guardian\Testing\Concerns\ChecksPageTranslations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionParameter;

class TranslationsTest extends TestCase
{
    use ChecksPageTranslations;

    /**
     * Lines translated for what Guardian uses without writing them, by why.
     */
    protected const USED_ELSEWHERE = [];

    protected static function packagePath(): string
    {
        return dirname(__DIR__, 2);
    }

    protected static function pagesPath(): string
    {
        return static::packagePath().'/src/Framework/Inertia/resources/js';
    }

    protected static function linesFilePath(): string
    {
        return static::packagePath().'/src/Framework/Inertia/resources/lines.json';
    }

    protected static function viewsPath(): string
    {
        return static::packagePath().'/src/Framework/Livewire/resources/views';
    }

    protected static function knownPageLines(): array
    {
        return ['Log in', 'Confirm new password'];
    }

    protected static function knownViewLines(): array
    {
        return ['Reset your password', 'Confirm new password'];
    }

    protected static function knownPhpLines(): array
    {
        return ['Email', 'Verification link sent!', 'Logged in'];
    }

    /**
     * Lines the code translates without writing them in a `__()`, so the scans of the trait miss them: read from where
     * they are written, so the list follows the code.
     *
     * @return array<int, string>
     */
    protected static function linesWrittenElsewhere(): array
    {
        return [
            // A status, translated by the front-end adapter when it is flashed.
            ForgotPassword::GENERIC_STATUS,
            (new ReflectionParameter([HasRateLimitedMessage::class, 'withRateLimitedMessage'], 'line'))->getDefaultValue(),
        ];
    }

    #[DataProvider('locales')]
    public function test_every_line_written_elsewhere_is_translated(string $locale): void
    {
        $missing = array_values(array_diff(static::linesWrittenElsewhere(), array_keys(static::translationsOf($locale))));

        $this->assertSame([], $missing, "Lines Guardian translates without writing them in a __() and without a [{$locale}] translation.");
    }

    #[DataProvider('locales')]
    public function test_every_translation_is_of_a_line_guardian_uses(string $locale): void
    {
        $source = '';

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(static::packagePath().'/src')) as $file) {
            if (preg_match('/\.(php|vue|tsx|ts|json)$/', $file->getFilename())) {
                $source .= file_get_contents($file->getPathname());
            }
        }

        // Quoted as PHP, a Blade attribute or a script writes it, its quotes escaped or not.
        $isUsed = fn (string $line): bool => array_filter(
            [$line, addcslashes($line, "'"), addcslashes($line, '"')],
            fn (string $form): bool => str_contains($source, "'{$form}'") || str_contains($source, "\"{$form}\""),
        ) !== [];

        $unused = array_values(array_filter(
            array_keys(static::translationsOf($locale)),
            fn (string $line): bool => ! $isUsed($line) && ! array_key_exists($line, self::USED_ELSEWHERE),
        ));

        $this->assertSame([], $unused, "Lines of [{$locale}] nothing in Guardian uses: remove them, or say why in USED_ELSEWHERE.");
    }

    /**
     * A literal attribute of a tallkit component escapes the scan of the views: each goes through __().
     */
    public function test_the_tallkit_devices_component_passes_its_lines_through_the_translator(): void
    {
        $view = file_get_contents(static::viewsPath().'/tallkit/components/devices.blade.php');

        $this->assertStringContainsString(":fallback=\"__('Never used')\"", $view);
        $this->assertDoesNotMatchRegularExpression('/\s(fallback|label|aria-label)="[^"]*[A-Za-z]/', $view);
    }
}
