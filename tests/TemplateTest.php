<?php

declare(strict_types=1);

namespace UIAwesome\Html\Helper\Tests;

use PHPForge\Support\LineEndingNormalizer;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use PHPUnit\Framework\TestCase;
use Stringable;
use UIAwesome\Html\Helper\Template;
use UIAwesome\Html\Helper\Tests\Provider\TemplateProvider;

use function restore_error_handler;
use function set_error_handler;

/**
 * Unit tests for the {@see Template} helper.
 *
 * {@see TemplateProvider} for test case data providers.
 */
#[Group('helper')]
final class TemplateTest extends TestCase
{
    public function testRenderKeepsPhpWarningForEmptyTokenKey(): void
    {
        $levels = [];

        set_error_handler(
            static function (int $level) use (&$levels): bool {
                $levels[] = $level;

                return true;
            },
        );

        try {
            $result = Template::render('{a}', ['' => 'x', '{a}' => 'y']);
        } finally {
            restore_error_handler();
        }

        self::assertSame(
            'y',
            $result,
            'Empty token key must not change the output.',
        );
        self::assertSame(
            [E_WARNING],
            $levels,
            "Empty token key must raise exactly one 'E_WARNING'.",
        );
    }

    /**
     * @param array<string, string> $tokens
     */
    #[DataProviderExternal(TemplateProvider::class, 'lineEndingNormalizationCases')]
    public function testRenderNormalizesAllLineEndingFormats(
        string $template,
        array $tokens,
        string $expected,
        string $message,
    ): void {
        self::assertEquals(
            LineEndingNormalizer::normalize(
                $expected,
            ),
            LineEndingNormalizer::normalize(
                Template::render($template, $tokens),
            ),
            $message,
        );
    }

    public function testRenderPreventsStrayCRCharacters(): void
    {
        $template = "Header: {title}\r\nContent: {body}\r\nFooter: {footer}";
        $tokens = ['{title}' => 'Test', '{body}' => 'Content', '{footer}' => 'End'];

        $result = Template::render($template, $tokens);

        self::assertStringNotContainsString(
            "\r",
            $result,
            'Output must not contain any carriage return characters',
        );

        $expected = 'Header: Test' . PHP_EOL . 'Content: Content' . PHP_EOL . 'Footer: End';

        self::assertEquals(
            LineEndingNormalizer::normalize(
                $expected,
            ),
            LineEndingNormalizer::normalize(
                $result,
            ),
            'CRLF templates must produce clean output',
        );
    }

    /**
     * @param array<string, bool|float|int|string|Stringable|null> $tokens
     */
    #[DataProviderExternal(TemplateProvider::class, 'tokenValueCases')]
    public function testRenderSubstitutesTokenValues(
        string $template,
        array $tokens,
        string $expected,
        string $message,
    ): void {
        self::assertSame($expected, Template::render($template, $tokens), $message);
    }

    public function testRenderTemplateWithActualNewlines(): void
    {
        $template = "{{prefix}}\n{{tag}}\n{{suffix}}";
        $tokenValues = [
            '{{prefix}}' => 'prefix',
            '{{tag}}' => '<div>content</div>',
            '{{suffix}}' => '',
        ];

        self::assertEquals(
            <<<HTML
            prefix
            <div>content</div>
            HTML,
            LineEndingNormalizer::normalize(
                Template::render($template, $tokenValues),
            ),
            'Should render template with actual newline characters.',
        );
    }

    public function testRenderTemplateWithAllTokens(): void
    {
        $template = '{{prefix}}\n{{tag}}\n{{suffix}}';
        $tokenValues = [
            '{{prefix}}' => 'prefix',
            '{{tag}}' => '<div>content</div>',
            '{{suffix}}' => '',
        ];

        self::assertEquals(
            <<<HTML
            prefix
            <div>content</div>
            HTML,
            LineEndingNormalizer::normalize(
                Template::render($template, $tokenValues),
            ),
            'Should render template with all tokens provided.',
        );
    }

    public function testRenderTemplateWithEmptyOrMissingTokens(): void
    {
        $template = '{{prefix}}\n{{tag}}\n{{suffix}}';
        $tokenValues = [
            '{{prefix}}' => '',
            '{{label}}' => '',
            '{{tag}}' => '<div>content</div>',
            '{{suffix}}' => 'suffix',
        ];

        self::assertEquals(
            <<<HTML
            <div>content</div>
            suffix
            HTML,
            LineEndingNormalizer::normalize(
                Template::render($template, $tokenValues),
            ),
            'Should render template with empty or missing tokens.',
        );
    }
}
