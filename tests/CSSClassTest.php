<?php

declare(strict_types=1);

namespace uiawesome\html\helper\tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group, TestWith};
use PHPUnit\Framework\TestCase;
use stdClass;
use Stringable;
use uiawesome\html\helper\CSSClass;
use uiawesome\html\helper\tests\provider\CSSClassProvider;
use UnitEnum;

use function bin2hex;
use function chr;
use function in_array;
use function sprintf;

/**
 * Unit tests for the {@see CSSClass} helper.
 *
 * {@see CSSClassProvider} for test case data providers.
 */
#[Group('helper')]
final class CSSClassTest extends TestCase
{
    /**
     * @param mixed[] $attributes
     * @param list<array{classes: mixed[]|string|Stringable|UnitEnum|null, override?: bool}> $operations
     * @param mixed[] $expected
     */
    #[DataProviderExternal(CSSClassProvider::class, 'values')]
    public function testAddClassAttributeValue(
        array $attributes,
        array $operations,
        array $expected,
        string $message,
    ): void {
        foreach ($operations as $operation) {
            $override = $operation['override'] ?? null;

            match ($override) {
                true => CSSClass::add($attributes, $operation['classes'], true),
                default => CSSClass::add($attributes, $operation['classes']),
            };
        }

        self::assertSame(
            $expected,
            $attributes,
            $message,
        );
    }

    public function testAddSeparatesNamesOnlyOnAsciiWhitespace(): void
    {
        for ($byte = 0; $byte <= 255; ++$byte) {
            $character = chr($byte);
            $isWhitespace = in_array($character, ["\t", "\n", "\f", "\r", ' '], true);

            $attributes = [];

            CSSClass::add($attributes, "a{$character}b");

            self::assertSame(
                ['class' => $isWhitespace ? 'a b' : "a{$character}b"],
                $attributes,
                sprintf("Byte '%s' must be a separator only if it is ASCII whitespace.", bin2hex($character)),
            );
        }
    }

    /**
     * @param mixed[] $attributes
     */
    #[TestWith([['class' => ['a b']], "Class name must be a string without whitespace; 'a b' given."])]
    #[TestWith([['class' => true], "Class name must be a string without whitespace; 'bool' given."])]
    #[TestWith([['class' => new stdClass()], "Value should be of type 'array', 'scalar', 'null', or 'enum'; 'stdClass' given."])]
    public function testThrowInvalidArgumentExceptionForInvalidExistingClass(array $attributes, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            $message,
        );

        CSSClass::add($attributes, 'btn');
    }

    /**
     * @param mixed[]|UnitEnum $classes
     */
    #[DataProviderExternal(CSSClassProvider::class, 'invalidNames')]
    public function testThrowInvalidArgumentExceptionForInvalidName(array|UnitEnum $classes, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            $message,
        );

        $attributes = [];

        CSSClass::add($attributes, $classes);
    }
}
