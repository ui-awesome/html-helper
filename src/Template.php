<?php

declare(strict_types=1);

namespace uiawesome\html\helper;

use Stringable;

use function explode;
use function implode;
use function str_replace;
use function strtr;

/**
 * Provides token substitution for template strings.
 *
 * This helper does not perform HTML encoding. Encode token values before rendering.
 */
final class Template
{
    /**
     * Renders a template string by substituting tokens with provided values.
     *
     * Converts literal `\n` sequences to line breaks and removes empty lines after substitution.
     *
     * @param string $template Template string containing tokens to be replaced.
     * @param array $tokenValues Token replacements keyed by token. Every value must be castable to `string`.
     *
     * @phpstan-param array<string, bool|float|int|string|Stringable|null> $tokenValues
     *
     * @return string Rendered template string with substituted values.
     */
    public static function render(string $template, array $tokenValues): string
    {
        $template = self::normalizeLineEndings($template);

        $lines = explode("\n", $template);

        $results = [];

        foreach ($lines as $line) {
            $value = strtr($line, $tokenValues);

            if ($value !== '') {
                $results[] = $value;
            }
        }

        return implode("\n", $results);
    }

    /**
     * Normalizes all line-ending formats to Unix LF (`\n`).
     *
     * Converts `\r\n`, `\r`, and literal `\n` sequences to actual `\n` line breaks.
     *
     * @param string $template Template string with potentially mixed line endings.
     *
     * @return string Template with normalized line endings.
     *
     * @infection-ignore-all Line ending normalization cannot be reliably mutation-tested on Windows due to
     * platform-specific behavior. Manual testing and integration tests on Unix/Linux CI environments provide coverage
     * for this logic.
     */
    private static function normalizeLineEndings(string $template): string
    {
        // first normalize actual CRLF and CR to LF
        $template = str_replace(["\r\n", "\r"], "\n", $template);

        // then convert literal `\n` sequences to actual newlines
        return str_replace('\n', "\n", $template);
    }
}
