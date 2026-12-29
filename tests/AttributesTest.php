<?php

declare(strict_types=1);

namespace UIAwesome\Html\Helper\Tests;

use PHPForge\Support\Stub\BackedString;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use PHPUnit\Framework\TestCase;
use ReflectionClassConstant;
use Stringable;
use UIAwesome\Html\Helper\Attributes;
use UIAwesome\Html\Helper\Tests\Provider\AttributesProvider;

use function html_entity_decode;
use function json_decode;
use function preg_match;

/**
 * Unit tests for the {@see Attributes} helper.
 *
 * {@see AttributesProvider} for test case data providers.
 */
#[Group('helper')]
final class AttributesTest extends TestCase
{
    /**
     * @param mixed[] $attributes
     * @param mixed[] $expected
     */
    #[DataProviderExternal(AttributesProvider::class, 'normalizeAttributes')]
    public function testNormalizeAttributes(array $attributes, array $expected, bool $encode = true): void
    {
        $normalizeAttribute = match ($encode) {
            true => Attributes::normalizeAttributes($attributes),
            false => Attributes::normalizeAttributes($attributes, false),
        };

        self::assertSame(
            $expected,
            $normalizeAttribute,
            'Should normalize attributes returning the expected array structure.',
        );
    }

    public function testOrderMapDeclaresAttributesInAscendingPriority(): void
    {
        $orderMap = new ReflectionClassConstant(Attributes::class, 'ORDER_MAP')->getValue();

        self::assertIsArray(
            $orderMap,
            'Priority map must be an array.',
        );

        $previous = -1;

        foreach ($orderMap as $name => $priority) {
            self::assertIsInt(
                $priority,
                "Priority of '{$name}' must be an integer.",
            );
            self::assertGreaterThan(
                $previous,
                $priority,
                "Priority of '{$name}' must exceed the previous entry.",
            );

            $previous = $priority;
        }
    }

    /**
     * @param mixed[] $attributes
     */
    #[DataProviderExternal(AttributesProvider::class, 'attributeOrdering')]
    public function testRenderAttributeOrdering(string $expected, array $attributes): void
    {
        self::assertSame(
            $expected,
            Attributes::render($attributes),
            'Should render attributes in the expected order.',
        );
    }

    /**
     * @param mixed[] $attributes
     */
    #[DataProviderExternal(AttributesProvider::class, 'emptyAndNullValues')]
    public function testRenderEmptyAndNullValues(string $expected, array $attributes): void
    {
        self::assertSame(
            $expected,
            Attributes::render($attributes),
            "Should handle empty and 'null' values as expected for each data set.",
        );
    }

    /**
     * @param mixed[] $attributes
     */
    #[DataProviderExternal(AttributesProvider::class, 'enumAttribute')]
    public function testRenderEnumAttributes(string $expected, array $attributes): void
    {
        self::assertSame(
            $expected,
            Attributes::render($attributes),
            'Should render enum attributes as expected for each data set.',
        );
    }

    /**
     * @param mixed[] $attributes
     * @param mixed[] $expected
     */
    #[DataProviderExternal(AttributesProvider::class, 'jsonRoundTrip')]
    public function testRenderJsonDecodesToTheInput(string $name, array $attributes, array $expected): void
    {
        $matches = [];

        self::assertSame(
            1,
            preg_match("/^ {$name}='([^']*)'$/D", Attributes::render($attributes), $matches),
            'JSON must be delimited by single quotes.',
        );
        self::assertSame(
            $expected,
            json_decode(html_entity_decode($matches[1] ?? '', ENT_QUOTES | ENT_HTML5), true),
            'Decoded attribute must equal the input.',
        );
    }

    public function testRenderJsonReplacesInvalidUtf8(): void
    {
        self::assertSame(
            " data-x='[\"Men\u{FFFD}\"]' data-y=\"Men\u{FFFD}\"",
            Attributes::render(['data' => ['x' => ["Men\xFC"], 'y' => "Men\xFC"]]),
            'Invalid bytes must become the replacement character.',
        );
    }

    public function testRenderJsonResolvesNestedValues(): void
    {
        self::assertSame(
            ' data-x=\'{"closure":["R\u0026D"],"enum":"value","stringable":"\u003Cb\u003E"}\'',
            Attributes::render(
                [
                    'data' => [
                        'x' => [
                            'closure' => static fn(): array => [static fn(): string => 'R&D'],
                            'enum' => BackedString::VALUE,
                            'stringable' => new class implements Stringable {
                                public function __toString(): string
                                {
                                    return '<b>';
                                }
                            },
                        ],
                    ],
                ],
            ),
            'Closures, enums and Stringable objects must be resolved.',
        );
    }

    /**
     * @param mixed[] $attributes
     */
    #[DataProviderExternal(AttributesProvider::class, 'hostileValues')]
    public function testRenderKeepsHostileValuesInsideTheQuotes(array $attributes): void
    {
        $entity = '&(?:amp|apos|gt|lt|quot);';

        self::assertMatchesRegularExpression(
            "/^ [a-z-]+=(?:\"(?:[^\"<>&]|{$entity})*+\"|'(?:[^'<>&]|{$entity})*+')$/D",
            Attributes::render($attributes),
            'Value must not contain its delimiter, a tag character or a raw ampersand.',
        );
    }

    /**
     * @param mixed[] $attributes
     */
    #[DataProviderExternal(AttributesProvider::class, 'maliciousValues')]
    public function testRenderMaliciousValues(string $expected, array $attributes): void
    {
        self::assertSame(
            $expected,
            Attributes::render($attributes),
            'Should sanitize malicious values to prevent XSS and security vulnerabilities.',
        );
    }

    /**
     * @param mixed[] $attributes
     */
    #[DataProviderExternal(AttributesProvider::class, 'styleAttributes')]
    public function testRenderStyleAttributes(string $expected, array $attributes): void
    {
        self::assertSame(
            $expected,
            Attributes::render($attributes),
            'Should render style attributes as expected for each data set.',
        );
    }

    /**
     * @param mixed[] $attributes
     */
    #[DataProviderExternal(AttributesProvider::class, 'renderTagAttributes')]
    public function testRenderTagAttributes(string $expected, array $attributes): void
    {
        self::assertSame(
            $expected,
            Attributes::render($attributes),
            'Should render attributes as expected for each data set.',
        );
    }
}
