<?php

declare(strict_types=1);

namespace uiawesome\html\helper\tests;

use Closure;
use InvalidArgumentException;
use PHPForge\Support\Stub\BackedString;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use PHPUnit\Framework\TestCase;
use ReflectionClassConstant;
use Stringable;
use uiawesome\html\helper\{Attributes, CSSClass};
use uiawesome\html\helper\exception\Message;
use uiawesome\html\helper\tests\provider\AttributesProvider;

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
     * @param list<mixed[]> $layers
     * @param mixed[] $expected
     */
    #[DataProviderExternal(AttributesProvider::class, 'merge')]
    public function testMerge(array $layers, array $expected): void
    {
        self::assertSame(
            $expected,
            Attributes::merge(...$layers),
            'Attributes must be merged under their full names.',
        );
    }

    public function testMergeKeepsTheMarkupOfBooleanAttributes(): void
    {
        $attributes = [
            'aria-hidden' => true,
            'data-menu' => true,
            'data-off' => false,
            'data-lazy-off' => static fn(): bool => false,
            'data-lazy-on' => static fn(): bool => true,
            'data-nested-off' => static fn(): Closure => static fn(): bool => false,
            'disabled' => true,
        ];

        self::assertSame(
            ' disabled aria-hidden="true" data-menu data-lazy-on',
            Attributes::render(Attributes::merge(['class' => null], $attributes)),
            'Merged attributes must render as the same attributes do without the merge.',
        );
        self::assertSame(
            Attributes::render($attributes),
            Attributes::render(Attributes::merge($attributes)),
            'The merge must not change what a boolean renders.',
        );
    }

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
    #[DataProviderExternal(AttributesProvider::class, 'bothForms')]
    public function testRenderAttributeInBothForms(string $expected, array $attributes): void
    {
        self::assertSame(
            $expected,
            Attributes::render($attributes),
            'Last value must win, whatever its form.',
        );
    }

    public function testRenderAttributeInBothFormsCallsClosureOnce(): void
    {
        $calls = 0;

        Attributes::render(
            [
                'aria' => ['label' => 'first'],
                'aria-label' => 'second',
                'title' => static function () use (&$calls): string {
                    return 'call ' . ++$calls;
                },
            ],
        );

        self::assertSame(
            1,
            $calls,
            'Closure of another attribute must be called once.',
        );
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
    #[DataProviderExternal(AttributesProvider::class, 'booleanValues')]
    public function testRenderBooleanValues(string $expected, array $attributes): void
    {
        self::assertSame(
            $expected,
            Attributes::render($attributes),
            'ARIA needs the text of the boolean; an HTML boolean attribute has no value.',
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

    #[DataProviderExternal(AttributesProvider::class, 'enumeratedBooleans')]
    public function testRenderEnumeratedBooleans(string $name, string $enabled, string $disabled): void
    {
        self::assertSame(
            " {$name}=\"{$enabled}\"",
            Attributes::render([$name => static fn(): bool => true]),
            "Keyword of 'true' must be rendered.",
        );
        self::assertSame(
            " {$name}=\"{$disabled}\"",
            Attributes::render([$name => false]),
            "Keyword of 'false' must be rendered.",
        );
        self::assertSame(
            '',
            Attributes::render([$name => null]),
            "'null' must omit the attribute.",
        );
    }

    /**
     * @param mixed[] $attributes
     */
    #[DataProviderExternal(AttributesProvider::class, 'groupMembers')]
    public function testRenderGroupMemberAsMergeDoes(string $expected, array $attributes): void
    {
        self::assertSame(
            $expected,
            Attributes::render($attributes),
            'Group member must be rendered under its full name.',
        );
        self::assertSame(
            $expected,
            Attributes::render(Attributes::merge($attributes)),
            'Merged group member must be rendered as the same attribute.',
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

    #[DataProviderExternal(AttributesProvider::class, 'hostileClassNames')]
    public function testRenderKeepsHostileClassNamesInsideTheQuotes(string $class): void
    {
        $attributes = ['class' => 'btn'];

        CSSClass::add($attributes, $class);

        $matches = [];

        self::assertSame(
            1,
            preg_match('/^ class="([^"<>]*)"$/D', Attributes::render($attributes), $matches),
            'Class list must be one quoted attribute without tag characters.',
        );
        self::assertSame(
            "btn {$class}",
            html_entity_decode($matches[1] ?? '', ENT_QUOTES | ENT_HTML5),
            'Decoded attribute must hold the class names as given.',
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

    public function testRenderMergedEmptyString(): void
    {
        $defaults = [
            'alt' => 'Chair',
            'class' => 'photo',
            'title' => 'Aeron',
        ];
        $caller = [
            'alt' => '',
            'class' => '',
            'title' => '',
        ];

        self::assertSame(
            ' class="photo" alt=""',
            Attributes::render(Attributes::merge($defaults, $caller)),
            'Later empty string must remove the title, empty the alternative text and add no class.',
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

    /**
     * @param mixed[] $attributes
     */
    #[DataProviderExternal(AttributesProvider::class, 'validNames')]
    public function testRenderValidNames(string $expected, array $attributes): void
    {
        self::assertSame(
            $expected,
            Attributes::render($attributes),
            'Name must reach the output unchanged.',
        );
    }

    /**
     * @param mixed[] $attributes
     */
    #[DataProviderExternal(AttributesProvider::class, 'invalidNames')]
    public function testThrowInvalidArgumentExceptionForInvalidName(array $attributes, string $name): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::INVALID_ATTRIBUTE_NAME->getMessage($name),
        );

        Attributes::render($attributes);
    }

    public function testThrowInvalidArgumentExceptionForInvalidNameBesideAttributeInBothForms(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::INVALID_ATTRIBUTE_NAME->getMessage('bad key'),
        );

        Attributes::render(
            [
                'aria' => ['label' => 'first'],
                'aria-label' => 'second',
                'bad key' => null,
            ],
        );
    }

    public function testThrowInvalidArgumentExceptionWhenMergedNameIsMissing(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::KEY_MUST_BE_NON_EMPTY_STRING->getMessage(),
        );

        Attributes::merge(['disabled']);
    }
}
