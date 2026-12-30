<?php

declare(strict_types=1);

namespace uiawesome\html\helper\benchmarks\support;

use BackedEnum;
use InvalidArgumentException;
use Stringable;
use uiawesome\html\helper\Validator;
use UnitEnum;

use function implode;
use function sprintf;

/**
 * Cases of {@see Validator}: numbers and allow-lists, each with the results or the message of the rejection.
 *
 * {@see Corpus} for the name, the runner and the repetitions of each case.
 */
final class ValidatorCases
{
    /**
     * Pairs of integer-like, decimal, signed, exponent, percentage and `Stringable` values with and without bounds.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function numeric(): array
    {
        return [
            [
                [
                    '42',
                    1,
                    100,
                ],
                [
                    true,
                    true,
                    false,
                ],
            ],
            [
                [
                    '+7',
                    null,
                    null,
                ],
                [
                    true,
                    true,
                    false,
                ],
            ],
            [
                [
                    '-3',
                    null,
                    null,
                ],
                [
                    false,
                    false,
                    false,
                ],
            ],
            [
                [
                    15,
                    0,
                    10,
                ],
                [
                    false,
                    false,
                    false,
                ],
            ],
            [
                [
                    '50%',
                    null,
                    null,
                ],
                [
                    false,
                    false,
                    true,
                ],
            ],
            [
                [
                    '0.5',
                    null,
                    null,
                ],
                [
                    false,
                    true,
                    true,
                ],
            ],
            [
                [
                    '1e3',
                    null,
                    null,
                ],
                [
                    false,
                    false,
                    false,
                ],
            ],
            [
                [
                    new StringableValue('12'),
                    10,
                    20,
                ],
                [
                    true,
                    true,
                    false,
                ],
            ],
            [
                [
                    ' 5',
                    null,
                    null,
                ],
                [
                    false,
                    false,
                    false,
                ],
            ],
            [
                [
                    '150%',
                    null,
                    null,
                ],
                [
                    false,
                    false,
                    false,
                ],
            ],
        ];
    }

    /**
     * Pairs of allowed values as enums, strings, a `Stringable`, an integer, `null` and `''`, against allow-lists of up
     * to 22 enum cases.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function oneOf(): array
    {
        return [
            [
                [
                    InputType::EMAIL,
                    InputType::cases(),
                    'type',
                ],
                true,
            ],
            [
                [
                    'password',
                    InputType::cases(),
                    'type',
                ],
                true,
            ],
            [
                [
                    'week',
                    InputType::cases(),
                    'type',
                ],
                true,
            ],
            [
                [
                    null,
                    InputType::cases(),
                    'type',
                ],
                true,
            ],
            [
                [
                    '',
                    ButtonSize::cases(),
                    'size',
                ],
                true,
            ],
            [
                [
                    ButtonSize::MEDIUM,
                    [
                        'sm',
                        'md',
                        'lg',
                    ],
                    'size',
                ],
                true,
            ],
            [
                [
                    new StringableValue('lg'),
                    ButtonSize::cases(),
                    'size',
                ],
                true,
            ],
            [
                [
                    3,
                    [
                        1,
                        2,
                        3,
                        4,
                        5,
                        6,
                    ],
                    'level',
                ],
                true,
            ],
            [
                [
                    HeadingLevel::FOUR,
                    HeadingLevel::cases(),
                    InputType::NUMBER,
                ],
                true,
            ],
        ];
    }

    /**
     * Pairs of `null` and `''` against the 99 cases of {@see Role}, which the allow-list normalizes before the empty
     * value returns.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function oneOfEmptyLarge(): array
    {
        return [
            [
                [
                    null,
                    Role::cases(),
                    'role',
                ],
                true,
            ],
            [
                [
                    '',
                    Role::cases(),
                    'role',
                ],
                true,
            ],
        ];
    }

    /**
     * Pairs of `null` and `''` against the 22 cases of {@see InputType}, which the allow-list normalizes before the
     * empty value returns.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function oneOfEmptyMedium(): array
    {
        return [
            [
                [
                    null,
                    InputType::cases(),
                    'type',
                ],
                true,
            ],
            [
                [
                    '',
                    InputType::cases(),
                    'type',
                ],
                true,
            ],
        ];
    }

    /**
     * Pairs of the first, a middle and the last value of the 22 cases of {@see InputType} and the 99 cases of
     * {@see Role}, and an integer of {@see HeadingLevel}, looked up by enum class.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function oneOfEnum(): array
    {
        return [
            [
                [
                    'button',
                    InputType::class,
                    'type',
                ],
                true,
            ],
            [
                [
                    'number',
                    InputType::class,
                    'type',
                ],
                true,
            ],
            [
                [
                    'week',
                    InputType::class,
                    'type',
                ],
                true,
            ],
            [
                [
                    'alert',
                    Role::class,
                    'role',
                ],
                true,
            ],
            [
                [
                    'menubar',
                    Role::class,
                    'role',
                ],
                true,
            ],
            [
                [
                    'window',
                    Role::class,
                    'role',
                ],
                true,
            ],
            [
                [
                    4,
                    HeadingLevel::class,
                    'level',
                ],
                true,
            ],
        ];
    }

    /**
     * Pairs of `null` and `''` against the enum classes {@see InputType} and {@see Role}, returned before the lookup.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function oneOfEnumEmpty(): array
    {
        return [
            [
                [
                    null,
                    InputType::class,
                    'type',
                ],
                true,
            ],
            [
                [
                    '',
                    InputType::class,
                    'type',
                ],
                true,
            ],
            [
                [
                    null,
                    Role::class,
                    'role',
                ],
                true,
            ],
            [
                [
                    '',
                    Role::class,
                    'role',
                ],
                true,
            ],
        ];
    }

    /**
     * Pairs of cases of the same enum and of another enum with a matching backing value, against the enum classes
     * {@see InputType} and {@see Role}.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function oneOfEnumInstance(): array
    {
        return [
            [
                [
                    InputType::EMAIL,
                    InputType::class,
                    'type',
                ],
                true,
            ],
            [
                [
                    Role::SEARCH,
                    InputType::class,
                    'type',
                ],
                true,
            ],
            [
                [
                    Role::MENUBAR,
                    Role::class,
                    'role',
                ],
                true,
            ],
            [
                [
                    InputType::CHECKBOX,
                    Role::class,
                    'role',
                ],
                true,
            ],
        ];
    }

    /**
     * Pairs of a value missing from the enum class {@see Role}, with the message that rejects it.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function oneOfEnumRejectLarge(): array
    {
        return [
            [
                [
                    'tab-list',
                    Role::class,
                    'role',
                ],
                self::notInList('tab-list', 'role', Role::cases()),
            ],
        ];
    }

    /**
     * Pairs of a value missing from the enum class {@see InputType}, with the message that rejects it.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function oneOfEnumRejectMedium(): array
    {
        return [
            [
                [
                    'datetime',
                    InputType::class,
                    'type',
                ],
                self::notInList('datetime', 'type', InputType::cases()),
            ],
        ];
    }

    /**
     * Pairs of an integer against the string-backed {@see InputType} and a numeric string against the integer-backed
     * {@see HeadingLevel}, which `tryFrom()` refuses before the message is built, with the message that rejects each.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function oneOfEnumRejectType(): array
    {
        return [
            [
                [
                    5,
                    InputType::class,
                    'type',
                ],
                self::notInList('5', 'type', InputType::cases()),
            ],
            [
                [
                    '4',
                    HeadingLevel::class,
                    'level',
                ],
                self::notInList('4', 'level', HeadingLevel::cases()),
            ],
        ];
    }

    /**
     * Pairs of a `Stringable` against the enum classes {@see InputType} and {@see Role}.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function oneOfEnumStringable(): array
    {
        return [
            [
                [
                    new StringableValue('email'),
                    InputType::class,
                    'type',
                ],
                true,
            ],
            [
                [
                    new StringableValue('menubar'),
                    Role::class,
                    'role',
                ],
                true,
            ],
        ];
    }

    /**
     * Pairs of integers against an allow-list of plain integers, which no enum or string shortcut covers.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function oneOfIntList(): array
    {
        return [
            [
                [
                    1,
                    [
                        1,
                        2,
                        3,
                        4,
                        5,
                        6,
                    ],
                    'level',
                ],
                true,
            ],
            [
                [
                    4,
                    [
                        1,
                        2,
                        3,
                        4,
                        5,
                        6,
                    ],
                    'level',
                ],
                true,
            ],
            [
                [
                    6,
                    [
                        1,
                        2,
                        3,
                        4,
                        5,
                        6,
                    ],
                    'level',
                ],
                true,
            ],
        ];
    }

    /**
     * Pairs of a pure enum and case names against the cases of {@see Alignment}, normalized to their names.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function oneOfPureEnum(): array
    {
        return [
            [
                [
                    Alignment::START,
                    Alignment::cases(),
                    'align',
                ],
                true,
            ],
            [
                [
                    'CENTER',
                    Alignment::cases(),
                    'align',
                ],
                true,
            ],
            [
                [
                    'END',
                    Alignment::cases(),
                    'align',
                ],
                true,
            ],
        ];
    }

    /**
     * Pairs of a value missing from the 99 cases of {@see Role}, with the message that rejects it.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function oneOfRejectLarge(): array
    {
        return [
            [
                [
                    'tab-list',
                    Role::cases(),
                    'role',
                ],
                self::notInList('tab-list', 'role', Role::cases()),
            ],
        ];
    }

    /**
     * Pairs of a value missing from the 22 cases of {@see InputType}, with the message that rejects it.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function oneOfRejectMedium(): array
    {
        return [
            [
                [
                    'datetime',
                    InputType::cases(),
                    'type',
                ],
                self::notInList('datetime', 'type', InputType::cases()),
            ],
        ];
    }

    /**
     * Pairs of a value missing from the 3 cases of {@see ButtonSize}, with the message that rejects it.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function oneOfRejectSmall(): array
    {
        return [
            [
                [
                    'xl',
                    ButtonSize::cases(),
                    'size',
                ],
                self::notInList('xl', 'size', ButtonSize::cases()),
            ],
        ];
    }

    /**
     * Pairs of a string and an enum against an allow-list of `Stringable` items, converted on every call.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function oneOfStringableItem(): array
    {
        $allowed = [
            new StringableValue('sm'),
            new StringableValue('md'),
            new StringableValue('lg'),
        ];

        return [
            [
                [
                    'md',
                    $allowed,
                    'size',
                ],
                true,
            ],
            [
                [
                    ButtonSize::LARGE,
                    $allowed,
                    'size',
                ],
                true,
            ],
        ];
    }

    /**
     * Checks integer-like, positive and offset values.
     *
     * @param list<mixed> $batch Value, minimum and maximum of each call.
     *
     * @return list<array{bool, bool, bool}> Results of `intLike()`, `positiveLike()` and `offsetLike()` of each call.
     */
    public static function runNumeric(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /**
             * @var array{int|string|Stringable, int|null, int|null} $item
             */
            [$value, $min, $max] = $item;

            $results[] = [
                Validator::intLike($value, $min, $max),
                Validator::positiveLike($value, $min, $max),
                Validator::offsetLike($value),
            ];
        }

        return $results;
    }

    /**
     * Validates values against allow-lists; every value of these cases passes.
     *
     * @param list<mixed> $batch Value, allow-list and argument name of each call.
     *
     * @return list<bool> `true` for each call that returned without an exception.
     */
    public static function runOneOf(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /**
             * @var array{int|string|Stringable|UnitEnum|null, list<scalar|UnitEnum|null>, string|UnitEnum} $item
             */
            [$value, $allowed, $argumentName] = $item;

            Validator::oneOf($value, $allowed, $argumentName);

            $results[] = true;
        }

        return $results;
    }

    /**
     * Validates values against the cases of enum classes; every value of these cases passes.
     *
     * @param list<mixed> $batch Value, enum class and argument name of each call.
     *
     * @return list<bool> `true` for each call that returned without an exception.
     */
    public static function runOneOfEnum(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /**
             * @var array{int|string|Stringable|UnitEnum|null, class-string<BackedEnum>, string|UnitEnum} $item
             */
            [$value, $enum, $argumentName] = $item;

            Validator::oneOfEnum($value, $enum, $argumentName);

            $results[] = true;
        }

        return $results;
    }

    /**
     * Validates values that enum classes reject.
     *
     * @param list<mixed> $batch Value, enum class and argument name of each call.
     *
     * @return list<string|null> Exception message of each call, or `null` for a call that returned.
     */
    public static function runOneOfEnumReject(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /**
             * @var array{int|string|Stringable|UnitEnum|null, class-string<BackedEnum>, string|UnitEnum} $item
             */
            [$value, $enum, $argumentName] = $item;

            try {
                Validator::oneOfEnum($value, $enum, $argumentName);

                $results[] = null;
            } catch (InvalidArgumentException $exception) {
                $results[] = $exception->getMessage();
            }
        }

        return $results;
    }

    /**
     * Validates values that allow-lists reject.
     *
     * @param list<mixed> $batch Value, allow-list and argument name of each call.
     *
     * @return list<string|null> Exception message of each call, or `null` for a call that returned.
     */
    public static function runOneOfReject(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /**
             * @var array{int|string|Stringable|UnitEnum|null, list<scalar|UnitEnum|null>, string|UnitEnum} $item
             */
            [$value, $allowed, $argumentName] = $item;

            try {
                Validator::oneOf($value, $allowed, $argumentName);

                $results[] = null;
            } catch (InvalidArgumentException $exception) {
                $results[] = $exception->getMessage();
            }
        }

        return $results;
    }

    /**
     * Returns the message that rejects a value missing from an allow-list of backed enum cases.
     *
     * Built from the message format and the case values, without the helpers under measurement.
     *
     * @param string $value Rejected value.
     * @param string $argumentName Argument name reported by the message.
     * @param list<ButtonSize|HeadingLevel|InputType|Role> $allowed Allow-list of the call.
     */
    private static function notInList(string $value, string $argumentName, array $allowed): string
    {
        $values = [];

        foreach ($allowed as $case) {
            $values[] = $case->value;
        }

        return sprintf(
            "Value '%s' is not in the list of valid values for '%s': '%s'.",
            $value,
            $argumentName,
            implode("', '", $values),
        );
    }
}
