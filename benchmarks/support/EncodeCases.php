<?php

declare(strict_types=1);

namespace uiawesome\html\helper\benchmarks\support;

use Stringable;
use uiawesome\html\helper\Encode;

use function str_repeat;

/**
 * Cases of {@see Encode}: content and attribute values, each with its encoded string.
 *
 * {@see Corpus} for the name, the runner and the repetitions of each case.
 */
final class EncodeCases
{
    /**
     * Pairs of two documents of about 17 KiB, one with markup, entities and multibyte text, one of plain ASCII.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function contentLong(): array
    {
        $article = str_repeat("<p>Résumé & \"quotes\" — 東京 <em>emphasis</em> > text</p>\n", 240);
        $plain = str_repeat('The quick brown fox jumps over the lazy dog. ', 380);

        return [
            [
                [
                    $article,
                    true,
                ],
                str_repeat(
                    "&lt;p&gt;Résumé &amp; \"quotes\" — 東京 &lt;em&gt;emphasis&lt;/em&gt; &gt; text&lt;/p&gt;\n",
                    240,
                ),
            ],
            [
                [
                    $plain,
                    true,
                ],
                $plain,
            ],
        ];
    }

    /**
     * Pairs of short labels and messages, plain and with characters to encode, with and without double encoding.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function contentShort(): array
    {
        return [
            [
                [
                    'Save changes',
                    true,
                ],
                'Save changes',
            ],
            [
                [
                    'Terms & Conditions',
                    true,
                ],
                'Terms &amp; Conditions',
            ],
            [
                [
                    '<script>alert("x")</script>',
                    true,
                ],
                '&lt;script&gt;alert("x")&lt;/script&gt;',
            ],
            [
                [
                    'Price < 100 & > 50',
                    true,
                ],
                'Price &lt; 100 &amp; &gt; 50',
            ],
            [
                [
                    'Already &amp; encoded',
                    false,
                ],
                'Already &amp; encoded',
            ],
            [
                [
                    'Already &amp; encoded',
                    true,
                ],
                'Already &amp;amp; encoded',
            ],
            [
                [
                    new StringableValue('Read more »'),
                    true,
                ],
                'Read more »',
            ],
        ];
    }

    /**
     * Encodes HTML content.
     *
     * @param list<mixed> $batch Content and double encoding flag of each call.
     *
     * @return list<string> Encoded content of each call.
     */
    public static function runContent(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /**
             * @var array{string|Stringable, bool} $item
             */
            [$content, $doubleEncode] = $item;

            $results[] = Encode::content($content, $doubleEncode);
        }

        return $results;
    }

    /**
     * Encodes HTML attribute values.
     *
     * @param list<mixed> $batch Value and double encoding flag of each call.
     *
     * @return list<string> Encoded value of each call.
     */
    public static function runValue(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /**
             * @var array{float|int|string|Stringable|null, bool} $item
             */
            [$value, $doubleEncode] = $item;

            $results[] = Encode::value($value, $doubleEncode);
        }

        return $results;
    }

    /**
     * Pairs of multibyte attribute values in several scripts, and one with an invalid UTF-8 byte.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function valueMultibyte(): array
    {
        return [
            [
                [
                    'Grüße aus München',
                    true,
                ],
                'Grüße aus München',
            ],
            [
                [
                    'Ελληνικά & λατινικά',
                    true,
                ],
                'Ελληνικά &amp; λατινικά',
            ],
            [
                [
                    '日本語のテキスト "引用"',
                    true,
                ],
                '日本語のテキスト &quot;引用&quot;',
            ],
            [
                [
                    '🚀 Launch <now>',
                    true,
                ],
                '🚀 Launch &lt;now&gt;',
            ],
            [
                [
                    "Invalid \xFF byte",
                    true,
                ],
                "Invalid \u{FFFD} byte",
            ],
        ];
    }

    /**
     * Pairs of attribute values of every accepted type, plain and with characters to encode.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function valueShort(): array
    {
        return [
            [
                [
                    'primary',
                    true,
                ],
                'primary',
            ],
            [
                [
                    'He said "yes" & left',
                    true,
                ],
                'He said &quot;yes&quot; &amp; left',
            ],
            [
                [
                    "O'Reilly <Media>",
                    true,
                ],
                'O&apos;Reilly &lt;Media&gt;',
            ],
            [
                [
                    42,
                    true,
                ],
                '42',
            ],
            [
                [
                    3.75,
                    true,
                ],
                '3.75',
            ],
            [
                [
                    null,
                    true,
                ],
                '',
            ],
            [
                [
                    new StringableValue('a&b'),
                    true,
                ],
                'a&amp;b',
            ],
            [
                [
                    '&quot;kept&quot;',
                    false,
                ],
                '&quot;kept&quot;',
            ],
        ];
    }
}
