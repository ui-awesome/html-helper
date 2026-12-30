<?php

declare(strict_types=1);

namespace uiawesome\html\helper;

use BackedEnum;
use InvalidArgumentException;
use Stringable;
use TypeError;
use uiawesome\html\helper\exception\Message;
use UnitEnum;

use function ctype_digit;
use function implode;
use function in_array;
use function is_float;
use function is_int;
use function is_numeric;
use function is_string;
use function max;
use function str_ends_with;
use function stripos;
use function strtolower;
use function substr;

/**
 * Provides validation helpers for numeric and allow-list checks.
 *
 * {@see Enum} for enum normalization during allow-list validation.
 */
final class Validator
{
    /**
     * Validates whether a value is an integer or an integer-like string within a specified range.
     *
     * Returns `true` only for non-empty integer input within bounds.
     *
     * @param int|string|Stringable $value Value to validate as integer-like.
     * @param int|null $min Minimum allowed value (inclusive). If `null`, minimum is zero.
     * @param int|null $max Optional maximum allowed value (inclusive). If `null`, no upper bound is enforced.
     *
     * @return bool `true` if the value is integer-like and within bounds, `false` otherwise.
     */
    public static function intLike(int|string|Stringable $value, int|null $min = null, int|null $max = null): bool
    {
        $min ??= 0;

        if ($value instanceof Stringable) {
            $value = (string) $value;
        }

        if ($value === '') {
            return false;
        }

        if (is_int($value)) {
            return $value >= $min && ($max === null || $value <= $max);
        }

        if ($value[0] === '+') {
            $value = substr($value, 1);
        }

        if ($value === '' || $value[0] === '-' || ctype_digit($value) === false) {
            return false;
        }

        return $value >= $min && ($max === null || $value <= $max);
    }

    /**
     * Validates whether a value represents an offset value.
     *
     * If the value is a string that ends with '%', the numeric part is validated as a non-negative number not greater
     * than '100'. Otherwise, the value is validated as a non-negative number not greater than '1'.
     *
     * @param float|int|string|Stringable $value Value to validate.
     *
     * @return bool `true` if the value matches the accepted format and bounds, `false` otherwise.
     */
    public static function offsetLike(float|int|string|Stringable $value): bool
    {
        if ($value instanceof Stringable) {
            $value = (string) $value;
        }

        if (is_string($value) && str_ends_with($value, '%')) {
            $percentValue = substr($value, 0, -1);

            return self::positiveLike($percentValue, max: 100);
        }

        return self::positiveLike($value, max: 1);
    }

    /**
     * Validates that a value is one of the allowed options for an HTML attribute or tag argument.
     *
     * Normalizes the provided value and allowed list, and checks strict membership. If the value is empty or `null`,
     * validation passes.
     *
     * @param int|string|Stringable|UnitEnum|null $value Value to validate.
     * @param list<scalar|UnitEnum|null> $allowed List of allowed values for validation.
     * @param string|UnitEnum $argumentName Argument name for error reporting (default: 'value').
     *
     * @throws InvalidArgumentException if the value is not in the allowed list.
     */
    public static function oneOf(
        int|string|Stringable|UnitEnum|null $value,
        array $allowed,
        string|UnitEnum $argumentName = 'value',
    ): void {
        $normalizedAllowedValues = [];

        foreach ($allowed as $item) {
            // backed enum cases and strings skip the general normalization, which returns the same values for them
            $normalizedAllowedValues[] = $item instanceof BackedEnum
                ? $item->value
                : (is_string($item) ? $item : Enum::normalizeValue($item));
        }

        /**
         * @var int|string|null $normalizedValue
         */
        $normalizedValue = is_string($value) ? $value : Enum::normalizeValue($value);

        if ($normalizedValue === '' || $normalizedValue === null) {
            return;
        }

        if (in_array($normalizedValue, $normalizedAllowedValues, true)) {
            return;
        }

        throw new InvalidArgumentException(
            Message::VALUE_NOT_IN_LIST->getMessage(
                $normalizedValue,
                Enum::normalizeValue($argumentName),
                implode("', '", Enum::normalizeStringArray($normalizedAllowedValues)),
            ),
        );
    }

    /**
     * Validates that a value is one of the backing values of an enum for an HTML attribute or tag argument.
     *
     * A backing value in lowercase matches in any ASCII letter case, as the keywords of an HTML enumerated attribute do.
     * A backing value with an uppercase letter matches only as declared. The value is not changed, so the caller keeps
     * its own spelling. Use {@see oneOf()} with the cases of the enum for an exact match.
     *
     * The value is looked up with `tryFrom()`, and the cases are read only to report a value that is not found. If the
     * value is empty or `null`, validation passes.
     *
     * @param int|string|Stringable|UnitEnum|null $value Value to validate.
     * @param string $enum Backed enum class whose backing values are the allowed values.
     * @param string|UnitEnum $argumentName Argument name for error reporting (default: 'value').
     *
     * @phpstan-param class-string<BackedEnum> $enum
     *
     * @throws InvalidArgumentException if the value is not one of the backing values of the enum.
     *
     * @see https://html.spec.whatwg.org/multipage/common-microsyntaxes.html#keywords-and-enumerated-attributes
     */
    public static function oneOfEnum(
        int|string|Stringable|UnitEnum|null $value,
        string $enum,
        string|UnitEnum $argumentName = 'value',
    ): void {
        /**
         * @var int|string|null $normalizedValue
         */
        $normalizedValue = is_string($value) ? $value : Enum::normalizeValue($value);

        if ($normalizedValue === '' || $normalizedValue === null) {
            return;
        }

        try {
            if (
                $enum::tryFrom($normalizedValue) !== null
                || (is_string($normalizedValue) && $enum::tryFrom(strtolower($normalizedValue)) !== null)
            ) {
                return;
            }
        } catch (TypeError) {
            // under strict typing, `tryFrom()` rejects a scalar of the other type than the backing type: never a case
        }

        throw new InvalidArgumentException(
            Message::VALUE_NOT_IN_LIST->getMessage(
                $normalizedValue,
                Enum::normalizeValue($argumentName),
                implode("', '", Enum::normalizeStringArray($enum::cases())),
            ),
        );
    }

    /**
     * Validates whether a value is a positive numeric value within a specified range.
     *
     * Returns `true` only for non-negative numeric input within bounds.
     *
     * @param float|int|string|Stringable $value Value to validate as positive numeric.
     * @param float|null $min Minimum allowed value (inclusive). Defaults to '0.0'. If provided and less than '0.0', it
     * is forced to '0.0'. The value must be greater than or equal to this bound.
     * @param float|null $max Optional maximum allowed value (inclusive). If `null`, no upper bound is enforced.
     *
     * @return bool `true` if the value is non-negative numeric and within bounds, `false` otherwise.
     */
    public static function positiveLike(
        float|int|string|Stringable $value,
        float|null $min = null,
        float|null $max = null,
    ): bool {
        $min = max($min ?? 0.0, 0.0);

        if (is_int($value) || is_float($value)) {
            return ($value >= $min) && ($max === null || $value <= $max);
        }

        if ($value instanceof Stringable) {
            $value = (string) $value;
        }

        if (is_numeric($value) === false) {
            return false;
        }

        if ($value[0] === '-' || $value[0] === ' ' || $value[-1] === ' ') {
            return false;
        }

        if (stripos($value, 'e') !== false) {
            return false;
        }

        return $value >= $min && ($max === null || $value <= $max);
    }
}
