<?php

declare(strict_types=1);

namespace uiawesome\html\helper\tests;

use BackedEnum;
use Closure;
use ErrorException;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use PHPUnit\Framework\TestCase;
use stdClass;
use Stringable;
use uiawesome\html\helper\exception\Message;
use uiawesome\html\helper\tests\provider\ValidatorProvider;
use uiawesome\html\helper\tests\support\Key;
use uiawesome\html\helper\Validator;
use UnitEnum;

/**
 * Unit tests for the {@see Validator} helper.
 *
 * {@see ValidatorProvider} for test case data providers.
 */
#[Group('helper')]
final class ValidatorTest extends TestCase
{
    #[DataProviderExternal(ValidatorProvider::class, 'intLike')]
    public function testIntegerLike(
        int|string|Stringable $value,
        int|null $min,
        int|null $max,
        bool $expected,
        string $message,
    ): void {
        self::assertSame(
            $expected,
            Validator::intLike($value, $min, $max),
            $message,
        );
    }

    #[DataProviderExternal(ValidatorProvider::class, 'integerText')]
    public function testIntegerLikeWithStringable(string $value, int|null $min, int|null $max, bool $expected): void
    {
        set_error_handler(
            static function (int $severity, string $message): never {
                throw new ErrorException(
                    $message,
                    0,
                    $severity,
                );
            },
        );

        try {
            self::assertSame(
                $expected,
                Validator::intLike($value, $min, $max),
                'String validation must match the expected result.',
            );
            self::assertSame(
                $expected,
                Validator::intLike(self::stringable($value), $min, $max),
                'Stringable validation must match the equivalent string without warnings.',
            );
        } finally {
            restore_error_handler();
        }
    }

    #[DataProviderExternal(ValidatorProvider::class, 'offsetLike')]
    public function testOffsetLike(
        int|float|string|Stringable $value,
        bool $expected,
        string $message,
    ): void {
        self::assertSame(
            $expected,
            Validator::offsetLike($value),
            $message,
        );
    }

    #[DataProviderExternal(ValidatorProvider::class, 'offsetText')]
    public function testOffsetLikeWithStringable(string $value, bool $expected): void
    {
        self::assertSame(
            $expected,
            Validator::offsetLike($value),
            'String validation must match the expected result.',
        );
        self::assertSame(
            $expected,
            Validator::offsetLike(self::stringable($value)),
            'Stringable validation must match the equivalent string.',
        );
    }

    #[DataProviderExternal(ValidatorProvider::class, 'oneOfEnumStringable')]
    public function testOneOfEnumConvertsStringableOnce(string $text): void
    {
        $value = new class ($text) implements Stringable {
            public int $conversions = 0;

            public function __construct(private readonly string $value) {}

            public function __toString(): string
            {
                $this->conversions++;

                return $this->value;
            }
        };

        try {
            Validator::oneOfEnum($value, Key::class, 'attribute');
        } catch (InvalidArgumentException) {
            // a rejected value reaches the exception message through the same single conversion
        }

        self::assertSame(
            1,
            $value->conversions,
            'Stringable must be converted exactly once.',
        );
    }

    /**
     * @param class-string<BackedEnum> $enum
     */
    #[DataProviderExternal(ValidatorProvider::class, 'oneOfEnumLetterCase')]
    public function testOneOfEnumIgnoresAsciiCaseOfLowercaseKeywords(
        string|Stringable $value,
        string $enum,
        bool $valid,
    ): void {
        self::assertSame(
            $valid,
            self::rejection(static fn() => Validator::oneOfEnum($value, $enum, 'attribute')) === null,
            'Only a keyword declared in lowercase may match another letter case.',
        );
    }

    /**
     * @param class-string<BackedEnum> $enum
     */
    #[DataProviderExternal(ValidatorProvider::class, 'oneOfEnum')]
    public function testOneOfEnumMatchesOneOfWithEnumCases(
        string|UnitEnum $attribute,
        int|string|Stringable|UnitEnum|null $value,
        string $enum,
        bool $exception,
        string $exceptionMessage,
    ): void {
        $expected = $exception ? $exceptionMessage : null;

        self::assertSame(
            $expected,
            self::rejection(static fn() => Validator::oneOf($value, $enum::cases(), $attribute)),
            'Allow-list of all enum cases must give the expected outcome.',
        );
        self::assertSame(
            $expected,
            self::rejection(static fn() => Validator::oneOfEnum($value, $enum, $attribute)),
            'Enum class must give the same outcome as its cases.',
        );
    }

    public function testOneOfFormatsNullAndBooleanAllowedValuesInExceptionMessage(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::VALUE_NOT_IN_LIST->getMessage('missing', 'attribute', "null', 'true', 'false"),
        );

        Validator::oneOf('missing', [null, true, false], 'attribute');
    }

    /**
     * @param list<scalar|UnitEnum|null> $allowed
     *
     * @throws InvalidArgumentException if one or more arguments are invalid, of incorrect type or format.
     */
    #[DataProviderExternal(ValidatorProvider::class, 'oneOf')]
    public function testOneOfWithValidValues(
        string|UnitEnum $attribute,
        int|string|Stringable|UnitEnum|null $value,
        array $allowed,
        bool $exception,
        string $exceptionMessage,
    ): void {
        if ($exception) {
            $this->expectException(InvalidArgumentException::class);
            $this->expectExceptionMessage(
                $exceptionMessage,
            );
        } else {
            $this->expectNotToPerformAssertions();
        }

        Validator::oneOf($value, $allowed, $attribute);
    }

    #[DataProviderExternal(ValidatorProvider::class, 'positiveLike')]
    public function testPositiveLike(
        int|float|string|Stringable $value,
        float|null $min,
        float|null $max,
        bool $expected,
        string $message,
    ): void {
        self::assertSame(
            $expected,
            Validator::positiveLike($value, $min, $max),
            $message,
        );
    }

    #[DataProviderExternal(ValidatorProvider::class, 'positiveText')]
    public function testPositiveLikeWithStringable(string $value, float|null $min, float|null $max, bool $expected): void
    {
        self::assertSame(
            $expected,
            Validator::positiveLike($value, $min, $max),
            'String validation must match the expected result.',
        );
        self::assertSame(
            $expected,
            Validator::positiveLike(self::stringable($value), $min, $max),
            'Stringable validation must match the equivalent string.',
        );
    }

    /**
     * @param list<mixed> $allowed
     */
    #[DataProviderExternal(ValidatorProvider::class, 'oneOfUnsupportedAllowedItem')]
    public function testThrowInvalidArgumentExceptionForUnsupportedAllowedItem(
        int|string|Stringable|UnitEnum|null $value,
        array $allowed,
    ): void {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::VALUE_SHOULD_BE_ARRAY_SCALAR_NULL_ENUM->getMessage(stdClass::class),
        );

        // @phpstan-ignore argument.type
        Validator::oneOf($value, $allowed, 'attribute');
    }

    public function testThrowInvalidArgumentExceptionWhenOneOfEnumUsesDefaultArgumentName(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::VALUE_NOT_IN_LIST->getMessage('missing', 'value', "aria-label', 'data-toggle', 'onclick"),
        );

        Validator::oneOfEnum('missing', Key::class);
    }

    /**
     * Returns the message of the {@see InvalidArgumentException} that a validation throws, or `null` if it passes.
     *
     * @param Closure(): void $validation Validation to run.
     */
    private static function rejection(Closure $validation): string|null
    {
        try {
            $validation();
        } catch (InvalidArgumentException $exception) {
            return $exception->getMessage();
        }

        return null;
    }

    private static function stringable(string $value): Stringable
    {
        return new readonly class ($value) implements Stringable {
            public function __construct(private string $value) {}

            public function __toString(): string
            {
                return $this->value;
            }
        };
    }
}
