<?php

declare(strict_types=1);

namespace uiawesome\html\helper\tests\provider;

use BackedEnum;
use PHPForge\Support\Stub\{BackedInteger, BackedString, Unit};
use stdClass;
use Stringable;
use uiawesome\html\helper\Enum;
use uiawesome\html\helper\exception\Message;
use uiawesome\html\helper\tests\support\{CoordinateUnits, Handler, Key, Priority};
use UnitEnum;

/**
 * Data provider for {@see \uiawesome\html\helper\tests\ValidatorTest} test cases.
 */
final class ValidatorProvider
{
    /**
     * @return array<string, array{string, int|null, int|null, bool}>
     */
    public static function integerText(): array
    {
        return [
            'above maximum' => [
                '6',
                null,
                5,
                false,
            ],
            'below minimum' => [
                '4',
                5,
                null,
                false,
            ],
            'decimal text' => [
                '1.0',
                null,
                null,
                false,
            ],
            'empty text' => [
                '',
                null,
                null,
                false,
            ],
            'inclusive bounds' => [
                '5',
                5,
                5,
                true,
            ],
            'integer with default bounds' => [
                '42',
                null,
                null,
                true,
            ],
            'leading space' => [
                ' 1',
                null,
                null,
                false,
            ],
            'negative text with negative minimum' => [
                '-1',
                -2,
                2,
                false,
            ],
            'negative zero' => [
                '-0',
                null,
                null,
                false,
            ],
            'non-numeric text' => [
                'abc',
                null,
                null,
                false,
            ],
            'plus sign only' => [
                '+',
                null,
                null,
                false,
            ],
            'plus-prefixed integer' => [
                '+1',
                null,
                null,
                true,
            ],
            'scientific notation' => [
                '1e2',
                null,
                null,
                false,
            ],
            'trailing space' => [
                '1 ',
                null,
                null,
                false,
            ],
            'zero with default bounds' => [
                '0',
                null,
                null,
                true,
            ],
        ];
    }

    /**
     * @return array<string, array{int|string|Stringable, int|null, int|null, bool, string}>
     */
    public static function intLike(): array
    {
        return [
            'integer above max' => [
                11,
                0,
                10,
                false,
                'Should be invalid value.',
            ],
            'integer below min' => [
                -2,
                -1,
                null,
                false,
                'Should be invalid value.',
            ],
            'integer equal min' => [
                0,
                0,
                null,
                true,
                'Should be valid value.',
            ],
            'integer max boundary equal' => [
                10,
                0,
                10,
                true,
                'Should be valid value.',
            ],
            'integer min equal null' => [
                0,
                null,
                null,
                true,
                'Should be valid value.',
            ],
            'integer negative min equal null' => [
                -1,
                null,
                null,
                false,
                'Should be invalid value.',
            ],
            'integer valid above min' => [
                5,
                0,
                null,
                true,
                'Should be valid value.',
            ],
            'integer within range' => [
                5,
                1,
                10,
                true,
                'Should be valid value.',
            ],
            'negative integer with negative minimum' => [
                -1,
                -2,
                2,
                true,
                'Negative integers remain valid within explicit negative bounds.',
            ],
            'string above max' => [
                '11',
                0,
                10,
                false,
                'Should be invalid value.',
            ],
            'string below min but below max' => [
                '0',
                5,
                10,
                false,
                'Should be invalid value.',
            ],
            'string equal max' => [
                '10',
                0,
                10,
                true,
                'Should be valid value.',
            ],
            'string equal min' => [
                '5',
                5,
                null,
                true,
                'Should be valid value.',
            ],
            'string equal with min and max' => [
                '5',
                5,
                10,
                true,
                'Should be valid value.',
            ],
            'string empty invalid' => [
                '',
                0,
                null,
                false,
                'Should be invalid value.',
            ],
            'string float' => [
                '3.5',
                0,
                null,
                false,
                'Should be invalid value.',
            ],
            'string in range' => [
                '5',
                0,
                10,
                true,
                'Should be valid value.',
            ],
            'string leading zero equal min' => [
                '05',
                5,
                null,
                true,
                'Should be valid value.',
            ],
            'string min equal null' => [
                '5',
                null,
                null,
                true,
                'Should be valid value.',
            ],
            'string negative min equal null' => [
                '-1',
                null,
                null,
                false,
                'Should be invalid value.',
            ],
            'string negative not allowed when min >= 0' => [
                '-1',
                0,
                null,
                false,
                'Should be invalid value.',
            ],
            'string non digit' => [
                'abc',
                0,
                null,
                false,
                'Should be invalid value.',
            ],
            'string numeric equals min' => [
                '0',
                0,
                null,
                true,
                'Should be valid value.',
            ],
            'string numeric valid' => [
                '5',
                0,
                null,
                true,
                'Should be valid value.',
            ],
            'string numeric with plus sign' => [
                '+1',
                0,
                null,
                true,
                'Should be valid value.',
            ],
            'string numeric within range' => [
                '3',
                1,
                5,
                true,
                'Should be valid value.',
            ],
            'string only plus sign' => [
                '+',
                0,
                null,
                false,
                'Should be invalid value.',
            ],
            'string scientific notation' => [
                '1e3',
                0,
                null,
                false,
                'Should be invalid value.',
            ],
            'string with spaces' => [
                ' 3 ',
                0,
                null,
                false,
                'Should be invalid value.',
            ],
            'string zero min equal null' => [
                '0',
                null,
                null,
                true,
                'Should be valid value.',
            ],
            'stringable' => [
                new class {
                    public function __toString(): string
                    {
                        return '5';
                    }
                },
                0,
                10,
                true,
                'Should be valid value.',
            ],
        ];
    }

    /**
     * @return array<string, array{float|int|string|Stringable, bool, string}>
     */
    public static function offsetLike(): array
    {
        return [
            'float above max invalid' => [
                1.1,
                false,
                'Should be invalid offset value.',
            ],
            'float middle valid' => [
                0.5,
                true,
                'Should be valid offset value.',
            ],
            'float negative invalid' => [
                -0.1,
                false,
                'Should be invalid offset value.',
            ],
            'integer lower bound valid' => [
                0,
                true,
                'Should be valid offset value.',
            ],
            'integer upper bound valid' => [
                1,
                true,
                'Should be valid offset value.',
            ],
            'string decimal above max invalid' => [
                '1.1',
                false,
                'Should be invalid offset value.',
            ],
            'string decimal within range' => [
                '0.5',
                true,
                'Should be valid offset value.',
            ],
            'string with percentage above max invalid' => [
                '101%',
                false,
                'Should be invalid offset value.',
            ],
            'string with percentage lower bound valid' => [
                '0%',
                true,
                'Should be valid offset value.',
            ],
            'string with percentage negative invalid' => [
                '-1%',
                false,
                'Should be invalid offset value.',
            ],
            'string with percentage plus sign valid' => [
                '+10%',
                true,
                'Should be valid offset value.',
            ],
            'string with percentage upper bound valid' => [
                '100%',
                true,
                'Should be valid offset value.',
            ],
            'string with percentage' => [
                '5%',
                true,
                'Should be valid offset value.',
            ],
        ];
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function offsetText(): array
    {
        return [
            'above maximum percent' => [
                '100.01%',
                false,
            ],
            'above maximum proportion' => [
                '1.01',
                false,
            ],
            'decimal percent' => [
                '12.5%',
                true,
            ],
            'empty text' => [
                '',
                false,
            ],
            'leading space percent' => [
                ' 50%',
                false,
            ],
            'maximum percent' => [
                '100%',
                true,
            ],
            'maximum proportion' => [
                '1',
                true,
            ],
            'middle percent' => [
                '50%',
                true,
            ],
            'middle proportion' => [
                '0.5',
                true,
            ],
            'missing percent number' => [
                '%',
                false,
            ],
            'negative percent' => [
                '-1%',
                false,
            ],
            'negative zero percent' => [
                '-0%',
                false,
            ],
            'non-numeric percent' => [
                'abc%',
                false,
            ],
            'plus-prefixed percent' => [
                '+50%',
                true,
            ],
            'repeated percent sign' => [
                '50%%',
                false,
            ],
            'scientific percent' => [
                '1e1%',
                false,
            ],
            'space after percent' => [
                '50% ',
                false,
            ],
            'space before percent' => [
                '50 %',
                false,
            ],
            'zero percent' => [
                '0%',
                true,
            ],
            'zero proportion' => [
                '0',
                true,
            ],
        ];
    }

    /**
     * @return array<string, array{string|UnitEnum, mixed, list<mixed>, bool, string}>
     */
    public static function oneOf(): array
    {
        return [
            'backed enum argument name' => [
                BackedString::VALUE,
                BackedString::VALUE,
                BackedString::cases(),
                false,
                '',
            ],
            'backed enum argument name not in list' => [
                BackedString::VALUE,
                'invalid_value',
                BackedString::cases(),
                true,
                Message::VALUE_NOT_IN_LIST->getMessage(
                    'invalid_value',
                    BackedString::VALUE->value,
                    implode('\', \'', self::normalizeAllowedValues(BackedString::cases())),
                ),
            ],
            'backed enum value in list' => [
                'attribute',
                BackedString::VALUE,
                BackedString::cases(),
                false,
                '',
            ],
            'empty allowed list' => [
                'attribute',
                'a',
                [],
                true,
                Message::VALUE_NOT_IN_LIST->getMessage(
                    'a',
                    'attribute',
                    '',
                ),
            ],
            'empty value-not-in-list' => [
                'attribute',
                '',
                [
                    'a',
                    'b',
                    'c',
                ],
                false,
                '',
            ],
            'integer value in integer list' => [
                'attribute',
                3,
                [
                    1,
                    2,
                    3,
                ],
                false,
                '',
            ],
            'integer value not in integer list' => [
                'attribute',
                4,
                [
                    1,
                    2,
                    3,
                ],
                true,
                Message::VALUE_NOT_IN_LIST->getMessage(
                    4,
                    'attribute',
                    implode('\', \'', self::normalizeAllowedValues([1, 2, 3])),
                ),
            ],
            'invalid enum comparison' => [
                'attribute',
                BackedString::VALUE,
                BackedInteger::cases(),
                true,
                Message::VALUE_NOT_IN_LIST->getMessage(
                    BackedString::VALUE->value,
                    'attribute',
                    implode('\', \'', self::normalizeAllowedValues(BackedInteger::cases())),
                ),
            ],
            'mixed enum types backed enum value found' => [
                'attribute',
                'value',
                [
                    BackedString::VALUE,
                    BackedInteger::VALUE,
                ],
                false,
                '',
            ],
            'mixed enum types enum instance found' => [
                'attribute',
                BackedString::VALUE,
                [
                    BackedString::VALUE,
                    BackedInteger::VALUE,
                ],
                false,
                '',
            ],
            'mixed enum types int value found' => [
                'attribute',
                1,
                [
                    BackedString::VALUE,
                    BackedInteger::VALUE,
                ],
                false,
                '',
            ],
            'mixed enum types string not found type strictness' => [
                'attribute',
                '1',
                [
                    BackedString::VALUE,
                    BackedInteger::VALUE,
                ],
                true,
                Message::VALUE_NOT_IN_LIST->getMessage(
                    '1',
                    'attribute',
                    implode('\', \'', self::normalizeAllowedValues([BackedString::VALUE, BackedInteger::VALUE])),
                ),
            ],
            'null value' => [
                'attribute',
                null,
                [
                    'a',
                    'b',
                    'c',
                ],
                false,
                '',
            ],
            'string case sensitive enum value' => [
                'attribute',
                'VALUE',
                [
                    BackedString::VALUE,
                ],
                true,
                Message::VALUE_NOT_IN_LIST->getMessage(
                    'VALUE',
                    'attribute',
                    implode('\', \'', self::normalizeAllowedValues([BackedString::VALUE])),
                ),
            ],
            'string digit does not match integer item' => [
                'attribute',
                '3',
                [
                    1,
                    2,
                    3,
                ],
                true,
                Message::VALUE_NOT_IN_LIST->getMessage(
                    '3',
                    'attribute',
                    implode('\', \'', self::normalizeAllowedValues([1, 2, 3])),
                ),
            ],
            'string value in list' => [
                'attribute',
                'a',
                [
                    'a',
                    'b',
                    'c',
                ],
                false,
                '',
            ],
            'string value not in list' => [
                'attribute',
                '1',
                [
                    'a',
                    'b',
                    'c',
                ],
                true,
                Message::VALUE_NOT_IN_LIST->getMessage(
                    '1',
                    'attribute',
                    implode('\', \'', self::normalizeAllowedValues(['a', 'b', 'c'])),
                ),
            ],
            'stringable' => [
                'attribute',
                new class {
                    public function __toString(): string
                    {
                        return 'b';
                    }
                },
                [
                    'a',
                    'b',
                    'c',
                ],
                false,
                '',
            ],
            'stringable allowed item' => [
                'attribute',
                'b',
                [
                    'a',
                    new class {
                        public function __toString(): string
                        {
                            return 'b';
                        }
                    },
                ],
                false,
                '',
            ],
            'unit enum value in list' => [
                'attribute',
                Unit::value,
                Unit::cases(),
                false,
                '',
            ],
        ];
    }

    /**
     * @return array<
     *   string,
     *   array{string|UnitEnum, int|string|Stringable|UnitEnum|null, class-string<BackedEnum>, bool, string},
     * >
     */
    public static function oneOfEnum(): array
    {
        return [
            'backed enum argument name' => [
                BackedString::VALUE,
                'missing',
                Key::class,
                true,
                Message::VALUE_NOT_IN_LIST->getMessage(
                    'missing',
                    BackedString::VALUE->value,
                    implode('\', \'', self::normalizeAllowedValues(Key::cases())),
                ),
            ],
            'case name instead of backing value' => [
                'attribute',
                'ON_CLICK',
                Key::class,
                true,
                Message::VALUE_NOT_IN_LIST->getMessage(
                    'ON_CLICK',
                    'attribute',
                    implode('\', \'', self::normalizeAllowedValues(Key::cases())),
                ),
            ],
            'empty string against integer-backed enum' => [
                'attribute',
                '',
                Priority::class,
                false,
                '',
            ],
            'empty string against string-backed enum' => [
                'attribute',
                '',
                Key::class,
                false,
                '',
            ],
            'integer against string-backed enum' => [
                'attribute',
                1,
                BackedString::class,
                true,
                Message::VALUE_NOT_IN_LIST->getMessage(
                    1,
                    'attribute',
                    implode('\', \'', self::normalizeAllowedValues(BackedString::cases())),
                ),
            ],
            'integer case' => [
                'attribute',
                2,
                Priority::class,
                false,
                '',
            ],
            'integer not in enum' => [
                'attribute',
                4,
                Priority::class,
                true,
                Message::VALUE_NOT_IN_LIST->getMessage(
                    4,
                    'attribute',
                    implode('\', \'', self::normalizeAllowedValues(Priority::cases())),
                ),
            ],
            'integer zero not in enum' => [
                'attribute',
                0,
                Priority::class,
                true,
                Message::VALUE_NOT_IN_LIST->getMessage(
                    0,
                    'attribute',
                    implode('\', \'', self::normalizeAllowedValues(Priority::cases())),
                ),
            ],
            'null against integer-backed enum' => [
                'attribute',
                null,
                Priority::class,
                false,
                '',
            ],
            'null against string-backed enum' => [
                'attribute',
                null,
                Key::class,
                false,
                '',
            ],
            'numeric string against integer-backed enum' => [
                'attribute',
                '2',
                Priority::class,
                true,
                Message::VALUE_NOT_IN_LIST->getMessage(
                    '2',
                    'attribute',
                    implode('\', \'', self::normalizeAllowedValues(Priority::cases())),
                ),
            ],
            'other integer-backed enum instance with matching value' => [
                'attribute',
                BackedInteger::VALUE,
                Priority::class,
                false,
                '',
            ],
            'other string-backed enum instance with matching value' => [
                'attribute',
                Handler::CLICK,
                Key::class,
                false,
                '',
            ],
            'other string-backed enum instance without matching value' => [
                'attribute',
                Handler::CHANGE,
                Key::class,
                true,
                Message::VALUE_NOT_IN_LIST->getMessage(
                    'onchange',
                    'attribute',
                    implode('\', \'', self::normalizeAllowedValues(Key::cases())),
                ),
            ],
            'pure enum instance matching by case name' => [
                'attribute',
                Unit::value,
                BackedString::class,
                false,
                '',
            ],
            'same integer-backed enum instance' => [
                'attribute',
                Priority::HIGH,
                Priority::class,
                false,
                '',
            ],
            'same string-backed enum instance' => [
                'attribute',
                Key::DATA_TOGGLE,
                Key::class,
                false,
                '',
            ],
            'string first case' => [
                'attribute',
                'aria-label',
                Key::class,
                false,
                '',
            ],
            'string last case' => [
                'attribute',
                'onclick',
                Key::class,
                false,
                '',
            ],
            'string middle case' => [
                'attribute',
                'data-toggle',
                Key::class,
                false,
                '',
            ],
            'string not in enum' => [
                'attribute',
                'on-click',
                Key::class,
                true,
                Message::VALUE_NOT_IN_LIST->getMessage(
                    'on-click',
                    'attribute',
                    implode('\', \'', self::normalizeAllowedValues(Key::cases())),
                ),
            ],
            'string-backed enum instance against integer-backed enum' => [
                'attribute',
                Key::ON_CLICK,
                Priority::class,
                true,
                Message::VALUE_NOT_IN_LIST->getMessage(
                    'onclick',
                    'attribute',
                    implode('\', \'', self::normalizeAllowedValues(Priority::cases())),
                ),
            ],
            'stringable matching value' => [
                'attribute',
                new class {
                    public function __toString(): string
                    {
                        return 'onclick';
                    }
                },
                Key::class,
                false,
                '',
            ],
            'stringable not in enum' => [
                'attribute',
                new class {
                    public function __toString(): string
                    {
                        return 'on-click';
                    }
                },
                Key::class,
                true,
                Message::VALUE_NOT_IN_LIST->getMessage(
                    'on-click',
                    'attribute',
                    implode('\', \'', self::normalizeAllowedValues(Key::cases())),
                ),
            ],
        ];
    }

    /**
     * @return array<string, array{string|Stringable, class-string<BackedEnum>, bool}>
     */
    public static function oneOfEnumLetterCase(): array
    {
        return [
            'capital letter' => [
                'Onclick',
                Key::class,
                true,
            ],
            'keyword with uppercase letters as declared' => [
                'objectBoundingBox',
                CoordinateUnits::class,
                true,
            ],
            'keyword with uppercase letters in lowercase' => [
                'objectboundingbox',
                CoordinateUnits::class,
                false,
            ],
            'keyword with uppercase letters in uppercase' => [
                'OBJECTBOUNDINGBOX',
                CoordinateUnits::class,
                false,
            ],
            'non-ASCII letter that folds to ASCII' => [
                "onclic\u{212A}",
                Key::class,
                false,
            ],
            'Stringable' => [
                new class implements Stringable {
                    public function __toString(): string
                    {
                        return 'ARIA-LABEL';
                    }
                },
                Key::class,
                true,
            ],
            'surrounding whitespace' => [
                ' ONCLICK',
                Key::class,
                false,
            ],
            'uppercase' => [
                'DATA-TOGGLE',
                Key::class,
                true,
            ],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function oneOfEnumStringable(): array
    {
        return [
            'rejected value' => ['on-click'],
            'valid value' => ['onclick'],
        ];
    }

    /**
     * @return array<string, array{int|string|Stringable|UnitEnum|null, list<mixed>}>
     */
    public static function oneOfUnsupportedAllowedItem(): array
    {
        return [
            'empty value' => [
                '',
                [
                    'a',
                    new stdClass(),
                ],
            ],
            'null value' => [
                null,
                [
                    new stdClass(),
                ],
            ],
            'value found before the unsupported item' => [
                'a',
                [
                    'a',
                    new stdClass(),
                ],
            ],
            'value not found' => [
                'z',
                [
                    'a',
                    new stdClass(),
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{float|int|string|Stringable, float|null, float|null, bool, string}>
     */
    public static function positiveLike(): array
    {
        return [
            'float equal min' => [
                10.0,
                10.0,
                null,
                true,
                'Should be valid value.',
            ],
            'float equal max' => [
                10.0,
                null,
                10.0,
                true,
                'Should be valid value.',
            ],
            'float negative invalid' => [
                -1.5,
                null,
                null,
                false,
                'Should be invalid value.',
            ],
            'float below min' => [
                15.5,
                16.0,
                null,
                false,
                'Should be invalid value.',
            ],
            'float above max' => [
                15.5,
                null,
                10.0,
                false,
                'Should be invalid value.',
            ],
            'float positive valid' => [
                1.5,
                null,
                null,
                true,
                'Should be valid value.',
            ],
            'float above min' => [
                5.5,
                5.0,
                null,
                true,
                'Should be valid value.',
            ],
            'float below max' => [
                2.5,
                null,
                10.0,
                true,
                'Should be valid value.',
            ],
            'float zero valid default min' => [
                0.0,
                null,
                null,
                true,
                'Should be valid value.',
            ],
            'float in range 0.0 to 1.0 lower bound' => [
                0.0,
                0.0,
                1.0,
                true,
                'Should be valid value (stroke-miterlimit).',
            ],
            'float in range 0.0 to 1.0 upper bound' => [
                1.0,
                0.0,
                1.0,
                true,
                'Should be valid value (stroke-miterlimit).',
            ],
            'float in range 0.0 to 1.0 middle' => [
                0.5,
                0.0,
                1.0,
                true,
                'Should be valid value (stroke-miterlimit).',
            ],
            'float below range 0.0 to 1.0' => [
                -0.1,
                0.0,
                1.0,
                false,
                'Should be invalid value.',
            ],
            'float above range 0.0 to 1.0' => [
                1.1,
                0.0,
                1.0,
                false,
                'Should be invalid value.',
            ],
            'integer equal min' => [
                11,
                11.0,
                null,
                true,
                'Should be valid value.',
            ],
            'integer equal max' => [
                10,
                null,
                10.0,
                true,
                'Should be valid value.',
            ],
            'integer negative invalid' => [
                -1,
                null,
                null,
                false,
                'Should be invalid value.',
            ],
            'integer below min' => [
                15,
                16.0,
                null,
                false,
                'Should be invalid value.',
            ],
            'integer above max' => [
                15,
                null,
                10.0,
                false,
                'Should be invalid value.',
            ],
            'integer positive valid' => [
                1,
                null,
                null,
                true,
                'Should be valid value.',
            ],
            'integer above min' => [
                6,
                5.0,
                null,
                true,
                'Should be valid value.',
            ],
            'integer below max' => [
                5,
                null,
                10.0,
                true,
                'Should be valid value.',
            ],
            'integer zero valid default min' => [
                0,
                null,
                null,
                true,
                'Should be valid value.',
            ],
            'string decimal equal min' => [
                '11.0',
                11.0,
                null,
                true,
                'Should be valid value.',
            ],
            'string decimal equal max' => [
                '10.0',
                null,
                10.0,
                true,
                'Should be valid value.',
            ],
            'string decimal below min' => [
                '15.5',
                16.0,
                null,
                false,
                'Should be invalid value.',
            ],
            'string decimal above max' => [
                '15.5',
                null,
                10.0,
                false,
                'Should be invalid value.',
            ],
            'string decimal positive valid' => [
                '1.5',
                null,
                null,
                true,
                'Should be valid value.',
            ],
            'string decimal above min' => [
                '5.5',
                5.0,
                null,
                true,
                'Should be valid value.',
            ],
            'string decimal below max' => [
                '2.5',
                null,
                10.0,
                true,
                'Should be valid value.',
            ],
            'string decimal in range 0.0 to 1.0' => [
                '0.75',
                0.0,
                1.0,
                true,
                'Should be valid value (stroke-miterlimit).',
            ],
            'string equal min' => [
                '10',
                10.0,
                null,
                true,
                'Should be valid value.',
            ],
            'string equal max' => [
                '10',
                null,
                10.0,
                true,
                'Should be valid value.',
            ],
            'string below min' => [
                '15',
                16.0,
                null,
                false,
                'Should be invalid value.',
            ],
            'string integer above max' => [
                '15',
                null,
                10.0,
                false,
                'Should be invalid value.',
            ],
            'string integer positive valid' => [
                '1',
                null,
                null,
                true,
                'Should be valid value.',
            ],
            'string integer above min' => [
                '6',
                5.0,
                null,
                true,
                'Should be valid value.',
            ],
            'string integer below max' => [
                '5',
                null,
                10.0,
                true,
                'Should be valid value.',
            ],
            'string negative float invalid' => [
                '-1.5',
                null,
                null,
                false,
                'Should be invalid value.',
            ],
            'string negative invalid' => [
                '-1',
                null,
                null,
                false,
                'Should be invalid value.',
            ],
            'string non numeric invalid' => [
                'abc',
                null,
                null,
                false,
                'Should be invalid value.',
            ],
            'string scientific notation invalid' => [
                '1e3',
                null,
                null,
                false,
                'Should be invalid value.',
            ],
            'string with leading space invalid' => [
                ' 1.5',
                null,
                null,
                false,
                'Should be invalid value.',
            ],
            'string with plus sign float invalid' => [
                '+1.5',
                null,
                null,
                true,
                'Should be valid value.',
            ],
            'string with plus sign invalid' => [
                '+1',
                null,
                null,
                true,
                'Should be valid value.',
            ],
            'string with trailing space invalid' => [
                '1.5 ',
                null,
                null,
                false,
                'Should be invalid value.',
            ],
            'string zero valid default min' => [
                '0.0',
                null,
                null,
                true,
                'Should be valid value.',
            ],
            'string zero integer valid default min' => [
                '0',
                null,
                null,
                true,
                'Should be valid value.',
            ],
            'string zero negative float invalid' => [
                '-0.0',
                null,
                null,
                false,
                'Should be invalid value.',
            ],
            'string zero negative invalid' => [
                '-0',
                null,
                null,
                false,
                'Should be invalid value.',
            ],
            'stringable negative invalid' => [
                new class {
                    public function __toString(): string
                    {
                        return '-1.5';
                    }
                },
                null,
                null,
                false,
                'Should be invalid value.',
            ],
            'stringable positive valid' => [
                new class {
                    public function __toString(): string
                    {
                        return '3.5';
                    }
                },
                null,
                null,
                true,
                'Should be valid value.',
            ],
            'stringable above min' => [
                new class {
                    public function __toString(): string
                    {
                        return '5.5';
                    }
                },
                5.0,
                null,
                true,
                'Should be valid value.',
            ],
            'stringable below max' => [
                new class {
                    public function __toString(): string
                    {
                        return '5.5';
                    }
                },
                null,
                10.0,
                true,
                'Should be valid value.',
            ],
            'stringable zero valid default min' => [
                new class {
                    public function __toString(): string
                    {
                        return '0';
                    }
                },
                null,
                null,
                true,
                'Should be valid value.',
            ],
            'stringable in range 0.0 to 1.0' => [
                new class {
                    public function __toString(): string
                    {
                        return '0.75';
                    }
                },
                0.0,
                1.0,
                true,
                'Should be valid value (stroke-miterlimit).',
            ],
        ];
    }

    /**
     * @return array<string, array{string, float|null, float|null, bool}>
     */
    public static function positiveText(): array
    {
        return [
            'above maximum' => [
                '0.6',
                null,
                0.5,
                false,
            ],
            'below minimum' => [
                '0.4',
                0.5,
                null,
                false,
            ],
            'decimal with default bounds' => [
                '3.5',
                null,
                null,
                true,
            ],
            'empty text' => [
                '',
                null,
                null,
                false,
            ],
            'inclusive bounds' => [
                '0.5',
                0.5,
                0.5,
                true,
            ],
            'leading space' => [
                ' 1',
                null,
                null,
                false,
            ],
            'negative decimal' => [
                '-1.5',
                null,
                null,
                false,
            ],
            'negative minimum clamped to zero' => [
                '0',
                -1.0,
                null,
                true,
            ],
            'negative zero' => [
                '-0',
                null,
                null,
                false,
            ],
            'non-numeric text' => [
                'abc',
                null,
                null,
                false,
            ],
            'percentage text' => [
                '50%',
                null,
                null,
                false,
            ],
            'plus-prefixed decimal' => [
                '+1.5',
                null,
                null,
                true,
            ],
            'scientific notation lowercase' => [
                '1e1',
                null,
                null,
                false,
            ],
            'scientific notation uppercase' => [
                '1E1',
                null,
                null,
                false,
            ],
            'surrounding tabs retain current policy' => [
                "\t1\t",
                null,
                null,
                true,
            ],
            'trailing space' => [
                '1 ',
                null,
                null,
                false,
            ],
            'zero with default bounds' => [
                '0',
                null,
                null,
                true,
            ],
        ];
    }

    /**
     * Normalizes allowed values for deterministic exception messages.
     *
     * @param mixed[] $values Values accepted by {@see Enum::normalizeStringArray()}.
     *
     * @return string[] Values converted to their message representation.
     */
    private static function normalizeAllowedValues(array $values): array
    {
        return Enum::normalizeStringArray($values);
    }
}
