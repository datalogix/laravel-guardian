<?php

namespace Datalogix\Guardian\Tests\Unit\Testing;

use Datalogix\Guardian\Testing\Concerns\ChecksPageTranslations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\SkippedWithMessageException;
use PHPUnit\Framework\TestCase;

class ChecksPageTranslationsTest extends TestCase
{
    use ChecksPageTranslations;

    protected static function packagePath(): string
    {
        return __DIR__.'/Fixtures/package';
    }

    protected static function knownPageLines(): array
    {
        return ['Log in'];
    }

    protected static function knownViewLines(): array
    {
        return ['Log out'];
    }

    protected static function knownPhpLines(): array
    {
        return ['Welcome back'];
    }

    public function test_it_reads_the_lines_of_both_stacks_without_those_of_comments(): void
    {
        $this->assertSame(["Don't leave", 'Hello, :name', "It's here", 'Log in', 'Welcome back'], static::pageLines());
    }

    public function test_it_reads_the_lines_the_php_code_writes_without_laravels_keys_or_variables(): void
    {
        $this->assertSame(['Hi, :name', "It's done", 'One visit|:count visits', 'Welcome back'], static::phpLines());
    }

    public function test_it_reads_the_lines_of_the_views(): void
    {
        $this->assertSame(["Don't leave", 'Log out', 'See you soon'], static::viewLines());
    }

    public function test_a_package_without_views_has_no_lines_of_them(): void
    {
        $check = new class('check') extends ChecksPageTranslationsTest
        {
            protected static function viewsPath(): string
            {
                return __DIR__.'/missing';
            }
        };

        $this->assertSame([], $check::viewLines());
    }

    public function test_a_check_of_what_the_package_does_not_have_is_skipped(): void
    {
        $this->expectException(SkippedWithMessageException::class);
        $this->expectExceptionMessage('No Livewire views in ['.__DIR__.'/missing].');

        $this->skipWithout(__DIR__.'/missing', 'Livewire views');
    }

    /**
     * @return array<string, array{0: string, 1: array<int, string>, 2: array<string, mixed>, 3: string}>
     */
    public static function failures(): array
    {
        return [
            'a line of the pages without a translation' => ['test_every_line_of_the_pages_is_translated', ['pt_BR'], ['translationsOf' => ['Hello, :name' => 'Olá, :name']], 'Log in'],
            'a line of the views without a translation' => ['test_every_line_of_the_views_is_translated', ['pt_BR'], ['translationsOf' => ["Don't leave" => 'Não saia']], 'Log out'],
            'a line of the PHP code without a translation' => ['test_every_line_of_the_php_code_is_translated', ['pt_BR'], ['translationsOf' => ['Welcome back' => 'Bem-vindo de volta']], "It's done"],
            'a translation that loses a placeholder' => ['test_every_translation_keeps_the_placeholders_of_its_line', ['pt_BR'], ['translationsOf' => ['Hello, :name' => 'Olá']], 'Hello, :name (:name)'],
            'a translation that loses a placeholder in capitals' => ['test_every_translation_keeps_the_placeholders_of_its_line', ['pt_BR'], ['translationsOf' => ['Hello, :Name' => 'Olá']], 'Hello, :Name (:Name)'],
            'a translation that loses a plural form' => ['test_every_translation_keeps_the_plural_forms_of_its_line', ['pt_BR'], ['translationsOf' => ['One visit|:count visits' => ':count visitas']], 'One visit|:count visits'],
            'a line of a call broken over lines without a translation' => ['test_every_line_of_the_pages_is_translated', ['pt_BR'], ['pagesPath' => __DIR__.'/Fixtures/wrapped/js', 'translationsOf' => ['Log in' => 'Entrar']], 'Log out of every device'],
            'a line of a call broken over lines the server does not send' => ['test_the_server_sends_exactly_the_lines_the_pages_show', [], ['pagesPath' => __DIR__.'/Fixtures/wrapped/js', 'linesFilePath' => __DIR__.'/Fixtures/wrapped/lines.json'], 'with the lines of the pages'],
            'lines the server sends that the pages no longer show' => ['test_the_server_sends_exactly_the_lines_the_pages_show', [], ['linesFilePath' => __DIR__.'/Fixtures/stale-lines.json'], 'with the lines of the pages'],
            'a known line the pages do not have' => ['test_the_pages_are_found', [], ['knownPageLines' => ['Missing line']], "contains 'Missing line'"],
            'no known line of the pages' => ['test_the_pages_are_found', [], ['knownPageLines' => []], 'is not empty'],
            'a known line the views do not have' => ['test_the_views_are_found', [], ['knownViewLines' => ['Missing line']], "contains 'Missing line'"],
            'no known line of the views' => ['test_the_views_are_found', [], ['knownViewLines' => []], 'is not empty'],
            'a known line the PHP code does not have' => ['test_the_php_lines_are_found', [], ['knownPhpLines' => ['Missing line']], "contains 'Missing line'"],
            'no known line of the PHP code' => ['test_the_php_lines_are_found', [], ['knownPhpLines' => []], 'is not empty'],
        ];
    }

    /**
     * @param  array<int, string>  $arguments
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('failures')]
    public function test_a_check_fails_on_what_it_guards_against(string $test, array $arguments, array $overrides, string $expected): void
    {
        $check = new class('check') extends ChecksPageTranslationsTest
        {
            /** @var array<string, mixed> */
            public static array $overrides = [];

            protected static function translationsOf(string $locale): array
            {
                return self::$overrides['translationsOf'] ?? parent::translationsOf($locale);
            }

            protected static function pagesPath(): string
            {
                return self::$overrides['pagesPath'] ?? parent::pagesPath();
            }

            protected static function linesFilePath(): string
            {
                return self::$overrides['linesFilePath'] ?? parent::linesFilePath();
            }

            protected static function knownPageLines(): array
            {
                return self::$overrides['knownPageLines'] ?? parent::knownPageLines();
            }

            protected static function knownViewLines(): array
            {
                return self::$overrides['knownViewLines'] ?? parent::knownViewLines();
            }

            protected static function knownPhpLines(): array
            {
                return self::$overrides['knownPhpLines'] ?? parent::knownPhpLines();
            }
        };
        $check::$overrides = $overrides;

        try {
            $check->{$test}(...$arguments);
        } catch (ExpectationFailedException $exception) {
            $this->assertStringContainsString($expected, $exception->getMessage().$exception->getComparisonFailure()?->getActualAsString());

            return;
        } catch (SkippedWithMessageException $exception) {
            $this->fail("{$test} was skipped: {$exception->getMessage()}");
        }

        $this->fail("{$test} passed.");
    }

    public function test_it_finds_the_locales_of_the_package(): void
    {
        $this->assertSame([['pt_BR']], static::locales());
    }
}
