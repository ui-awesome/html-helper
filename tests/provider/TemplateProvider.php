<?php

declare(strict_types=1);

namespace uiawesome\html\helper\tests\provider;

use Stringable;

/**
 * Data provider for {@see \uiawesome\html\helper\tests\TemplateTest} test cases.
 */
final class TemplateProvider
{
    /**
     * @return array<
     *   string,
     *   array{template: string, tokens: array<string, string>, expected: string, message: string},
     * >
     */
    public static function lineEndingNormalizationCases(): array
    {
        return [
            'CRLF and literal backslash-n combination' => [
                'template' => "Line 1: {token1}\r\nLine 2: {token2}\nLine 3: {token3}",
                'tokens' => [
                    '{token1}' => 'A',
                    '{token2}' => 'B',
                    '{token3}' => 'C',
                ],
                'expected' => 'Line 1: A' . PHP_EOL . 'Line 2: B' . PHP_EOL . 'Line 3: C',
                'message' => 'Combination of CRLF and literal backslash-n must be handled correctly',
            ],
            'empty lines filtering' => [
                'template' => "Line 1: {token1}\n\nLine 2: {token2}\n\n\nLine 3: {token3}",
                'tokens' => [
                    '{token1}' => 'A',
                    '{token2}' => 'B',
                    '{token3}' => 'C',
                ],
                'expected' => 'Line 1: A' . PHP_EOL . 'Line 2: B' . PHP_EOL . 'Line 3: C',
                'message' => 'Empty lines must be filtered from output',
            ],
            'lines empty after substitution filtering' => [
                'template' => "Line 1: {token1}\n{empty}\nLine 2: {token2}",
                'tokens' => [
                    '{token1}' => 'A',
                    '{empty}' => '',
                    '{token2}' => 'B',
                ],
                'expected' => 'Line 1: A' . PHP_EOL . 'Line 2: B',
                'message' => 'Lines that become empty after substitution must be filtered',
            ],
            'literal backslash-n conversion' => [
                'template' => 'Line 1: {token1}\nLine 2: {token2}',
                'tokens' => [
                    '{token1}' => 'A',
                    '{token2}' => 'B',
                ],
                'expected' => 'Line 1: A' . PHP_EOL . 'Line 2: B',
                'message' => 'Literal backslash-n sequences must be converted to actual newlines',
            ],
            'mixed line endings normalization' => [
                'template' => "Line 1: {token1}\r\nLine 2: {token2}\nLine 3: {token3}\rLine 4: {token4}",
                'tokens' => [
                    '{token1}' => 'A',
                    '{token2}' => 'B',
                    '{token3}' => 'C',
                    '{token4}' => 'D',
                ],
                'expected' => 'Line 1: A' . PHP_EOL . 'Line 2: B' . PHP_EOL . 'Line 3: C' . PHP_EOL . 'Line 4: D',
                'message' => 'Mixed line endings must be normalized consistently',
            ],
            'old Mac CR (\\r) normalization' => [
                'template' => "Line 1: {token1}\rLine 2: {token2}\rLine 3: {token3}",
                'tokens' => [
                    '{token1}' => 'A',
                    '{token2}' => 'B',
                    '{token3}' => 'C',
                ],
                'expected' => 'Line 1: A' . PHP_EOL . 'Line 2: B' . PHP_EOL . 'Line 3: C',
                'message' => 'CR line endings must be normalized correctly',
            ],
            'unix LF (\\n) handling' => [
                'template' => "Line 1: {token1}\nLine 2: {token2}\nLine 3: {token3}",
                'tokens' => [
                    '{token1}' => 'A',
                    '{token2}' => 'B',
                    '{token3}' => 'C',
                ],
                'expected' => 'Line 1: A' . PHP_EOL . 'Line 2: B' . PHP_EOL . 'Line 3: C',
                'message' => 'LF line endings must be handled correctly',
            ],
            'windows CRLF (\\r\\n) normalization' => [
                'template' => "Line 1: {token1}\r\nLine 2: {token2}\r\nLine 3: {token3}",
                'tokens' => [
                    '{token1}' => 'A',
                    '{token2}' => 'B',
                    '{token3}' => 'C',
                ],
                'expected' => 'Line 1: A' . PHP_EOL . 'Line 2: B' . PHP_EOL . 'Line 3: C',
                'message' => 'CRLF line endings must be normalized correctly',
            ],
        ];
    }

    /**
     * @return array<
     *   string,
     *   array{
     *     template: string,
     *     tokens: array<string, bool|float|int|string|Stringable|null>,
     *     expected: string,
     *     message: string,
     *   },
     * >
     */
    public static function tokenValueCases(): array
    {
        return [
            'boolean token values' => [
                'template' => "{a}\n{b}\n{c}",
                'tokens' => [
                    '{a}' => true,
                    '{b}' => false,
                    '{c}' => 'x',
                ],
                'expected' => "1\nx",
                'message' => "Value 'true' must render as '1' and 'false' must remove its line.",
            ],
            'float token value' => [
                'template' => '{a}',
                'tokens' => ['{a}' => 1.5],
                'expected' => '1.5',
                'message' => 'Float value must render as its string form.',
            ],
            'indented token line' => [
                'template' => '  {a}',
                'tokens' => ['{a}' => 'x'],
                'expected' => '  x',
                'message' => 'Indentation around the token must be preserved.',
            ],
            'integer token values' => [
                'template' => "{a}\n{b}",
                'tokens' => [
                    '{a}' => 0,
                    '{b}' => 42,
                ],
                'expected' => "0\n42",
                'message' => "Integer values, including '0', must keep their lines.",
            ],
            'null token value' => [
                'template' => "{a}\n{b}",
                'tokens' => [
                    '{a}' => null,
                    '{b}' => 'x',
                ],
                'expected' => 'x',
                'message' => "Value 'null' must remove its line.",
            ],
            'stringable token value' => [
                'template' => "{a}\n{b}",
                'tokens' => [
                    '{a}' => new class {
                        public function __toString(): string
                        {
                            return 's';
                        }
                    },
                    '{b}' => '',
                ],
                'expected' => 's',
                'message' => 'Stringable value must render as its string.',
            ],
            'token that prefixes another token' => [
                'template' => "{a}\n{a}b",
                'tokens' => [
                    '{a}' => 'x',
                    '{a}b' => 'y',
                ],
                'expected' => "x\ny",
                'message' => 'Longest token must win on each line.',
            ],
            'token value that looks like a token' => [
                'template' => "{a}\n{b}",
                'tokens' => [
                    '{a}' => '{b}',
                    '{b}' => 'B',
                ],
                'expected' => "{b}\nB",
                'message' => 'Substituted text must not be substituted again.',
            ],
            'token value with blank lines' => [
                'template' => "{a}\n{b}",
                'tokens' => [
                    '{a}' => "x\n\ny",
                    '{b}' => 'z',
                ],
                'expected' => "x\n\ny\nz",
                'message' => 'Blank lines inside a value must be preserved.',
            ],
            'token value with surrounding whitespace' => [
                'template' => '{a}',
                'tokens' => ['{a}' => '  x  '],
                'expected' => '  x  ',
                'message' => 'Whitespace around a value must be preserved.',
            ],
            'token without a value' => [
                'template' => "{a}\n{missing}",
                'tokens' => ['{a}' => 'x'],
                'expected' => "x\n{missing}",
                'message' => 'Token without a value must stay literal.',
            ],
        ];
    }
}
