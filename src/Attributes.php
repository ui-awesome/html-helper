<?php

declare(strict_types=1);

namespace UIAwesome\Html\Helper;

use Closure;

use function array_intersect_key;
use function array_map;
use function array_replace;
use function count;
use function implode;
use function is_array;
use function is_bool;
use function is_float;
use function is_int;
use function is_string;
use function json_encode;
use function preg_match;
use function rtrim;
use function str_starts_with;

/**
 * Provides normalization and rendering for HTML attribute arrays.
 */
final class Attributes
{
    /**
     * JSON flags for encoded attribute values.
     *
     * They escape `&`, `<`, `>`, `"` and `'` inside the strings of the JSON, so a single-quoted attribute holds it without
     * HTML encoding, and they replace invalid UTF-8 as {@see Encode::value()} does.
     */
    private const int JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS
        | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR;
    /**
     * JSON flags for raw attribute values.
     */
    private const int JSON_FLAGS_RAW = JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;
    /**
     * @var array<string, int> Maps HTML attributes to their rendering order priority.
     *
     * Lower numbers indicate higher priority in the rendered output. Entries must be declared in ascending priority
     * order: {@see sortAttributes()} returns the prioritized attributes in declaration order.
     */
    private const array ORDER_MAP = [
        'class' => 0,
        'id' => 1,
        'name' => 2,
        'type' => 3,
        'http-equiv' => 4,
        'value' => 5,
        'href' => 6,
        'src' => 7,
        'for' => 8,
        'title' => 9,
        'alt' => 10,
        'role' => 11,
        'tabindex' => 12,
        'srcset' => 13,
        'form' => 14,
        'action' => 15,
        'method' => 16,
        'selected' => 17,
        'checked' => 18,
        'readonly' => 19,
        'disabled' => 20,
        'multiple' => 21,
        'size' => 22,
        'maxlength' => 23,
        'width' => 24,
        'height' => 25,
        'rows' => 26,
        'cols' => 27,
        'rel' => 28,
        'as' => 29,
        'media' => 30,
        'data' => 31,
        'style' => 32,
        'aria' => 33,
        'on' => 34,
        'data-ng' => 35,
        'ng' => 36,
    ];
    /**
     * Double quote character for attribute rendering.
     */
    private const string QUOTE_DOUBLE = '"';
    /**
     * Single quote character for attribute rendering.
     */
    private const string QUOTE_SINGLE = '\'';
    /**
     * Regular expression for valid attribute names.
     */
    private const string VALID_ATTRIBUTE_NAME_PATTERN = '/^[a-zA-Z_][a-zA-Z0-9_-]*$/';

    /**
     * Normalizes an array of HTML attributes into a flat associative array with processed values.
     *
     * Returns a normalized array instead of an HTML string.
     *
     * @param mixed[] $attributes Associative array of attribute names and values.
     * @param bool $encode Whether to HTML-encode `string` values.
     *
     * @return array<string, bool|string> Flat associative array with normalized values. Boolean attributes may return
     * `true`.
     */
    public static function normalizeAttributes(array $attributes, bool $encode = true): array
    {
        $normalized = [];

        $sorted = self::sortAttributes($attributes);

        foreach ($sorted as $name => $values) {
            if (is_string($name) && $values !== '' && $values !== null && self::isValidAttributeName($name)) {
                // plain strings need no normalization beyond encoding
                $processed = is_string($values)
                    ? ($encode ? Encode::value($values) : $values)
                    : self::normalizeAttributeValue($name, $values, $encode);

                if (is_array($processed)) {
                    foreach ($processed as $key => $value) {
                        $normalized[$key] = $value;
                    }
                } elseif ($processed !== '') {
                    $normalized[$name] = $processed;
                }
            }
        }

        return $normalized;
    }

    /**
     * Renders an array of HTML attributes into a string.
     *
     * Validates names, normalizes values, and returns attributes in a stable order.
     *
     * @param mixed[] $attributes Associative array of attribute names and values.
     *
     * @return string Rendered HTML attributes string.
     */
    public static function render(array $attributes): string
    {
        $html = '';

        foreach (self::normalizeAttributes($attributes) as $name => $value) {
            if (is_string($value) === false) {
                // an enabled boolean attribute has no value, such as `checked`
                $html .= " {$name}";

                continue;
            }

            // JSON and style values can hold double quotes
            $quote = $name === 'style' || str_starts_with($value, '{') || str_starts_with($value, '[')
                ? self::QUOTE_SINGLE
                : self::QUOTE_DOUBLE;

            $html .= " {$name}={$quote}{$value}{$quote}";
        }

        return $html;
    }

    /**
     * Expands namespaced attributes into flat key-value pairs.
     *
     * @param mixed[] $values Associative array of attribute names and values.
     * @param string $prefix Attribute namespace prefix (for example, `data`, `aria`, `on`).
     * @param bool $encode Whether to HTML-encode string values.
     * @param bool $dashedPrefix Whether to use dashed key format (`prefix-key`) or concatenated format
     * (`prefixkey`).
     *
     * @return array<string, string> Associative array of expanded attribute key-value pairs.
     */
    private static function expandPrefixedAttributes(
        array $values,
        string $prefix,
        bool $encode,
        bool $dashedPrefix = true,
    ): array {
        $result = [];

        foreach ($values as $n => $v) {
            if ($v !== null && is_string($n) && self::isValidAttributeName($n)) {
                $key = $dashedPrefix
                    ? "{$prefix}-{$n}"
                    : (str_starts_with($n, $prefix) ? $n : "{$prefix}{$n}");

                $result[$key] = self::normalizeEntry($v, $encode);
            }
        }

        return $result;
    }

    /**
     * Validates that an attribute name follows HTML naming rules.
     *
     * Ensures that the provided attribute name is non-empty and matches the allowed HTML attribute naming pattern.
     *
     * Accepts attribute names that are either explicitly listed in the {@see ORDER_MAP} or conform to the
     * {@see VALID_ATTRIBUTE_NAME_PATTERN} regular expression, which enforces starting with a letter or underscore and
     * allows only alphanumeric characters, hyphens, and underscores.
     *
     * This validation is used to reject invalid attribute names during tag rendering.
     *
     * @param string $name Attribute name to validate.
     *
     * @return bool Whether the Attribute name is valid, according to HTML rules.
     */
    private static function isValidAttributeName(string $name): bool
    {
        return isset(self::ORDER_MAP[$name]) || preg_match(self::VALID_ATTRIBUTE_NAME_PATTERN, $name) === 1;
    }

    /**
     * Normalizes a single attribute value into its processed form.
     *
     * Applies transformation logic based on the attribute name and value type.
     * - Returns `true` for `bool` attributes to distinguish them from `string` values.
     * - Returns a `string` for standard attributes.
     * - Returns an `array` for attributes that expand into multiple keys (like `data-*`).
     *
     * @param string $name Attribute name.
     * @param mixed $values Attribute value to normalize.
     * @param bool $encode Whether to HTML-encode string values.
     *
     * @return array<string, string>|string|true Normalized attribute value(s).
     */
    private static function normalizeAttributeValue(string $name, mixed $values, bool $encode): array|string|true
    {
        $values = self::resolveValue($values);

        if ($values === '' || $values === null) {
            return '';
        }

        if (is_bool($values)) {
            return $values ? true : '';
        }

        if (is_string($values)) {
            return $encode ? Encode::value($values) : $values;
        }

        $flags = $encode ? self::JSON_FLAGS : self::JSON_FLAGS_RAW;

        if (is_array($values)) {
            return match ($name) {
                'class' => self::normalizeClassValue($values, $encode),
                'aria', 'data', 'data-ng', 'ng' => self::expandPrefixedAttributes($values, $name, $encode),
                'on' => self::expandPrefixedAttributes($values, 'on', $encode, false),
                'style' => self::normalizeStyleValue($values, $encode),
                default => json_encode($values, $flags),
            };
        }

        return json_encode($values, $flags);
    }

    /**
     * Normalizes a class list item to its string representation.
     *
     * @param mixed $value Class list item.
     *
     * @return string Class list item, not HTML-encoded.
     */
    private static function normalizeClassItem(mixed $value): string
    {
        $normalized = Enum::normalizeValue($value);

        if (is_array($normalized)) {
            return json_encode($normalized, self::JSON_FLAGS);
        }

        return (string) $normalized;
    }

    /**
     * Normalizes class attribute values into a space-separated string.
     *
     * Encodes the whole list, because the JSON of an array item can stand next to other items: the attribute is then not
     * recognized as JSON and gets double quotes.
     *
     * @param mixed[] $values Array of class names.
     * @param bool $encode Whether to HTML-encode the list.
     *
     * @return string Space-separated class names, or empty string if no classes.
     */
    private static function normalizeClassValue(array $values, bool $encode): string
    {
        $classes = implode(' ', array_map(self::normalizeClassItem(...), $values));

        return $encode
            ? Encode::value($classes)
            : $classes;
    }

    /**
     * Normalizes one entry of an expanded attribute or of a `style` array to its attribute text.
     *
     * HTML-encodes a string. An array becomes JSON, which {@see JSON_FLAGS} make safe without HTML encoding.
     *
     * @param mixed $value Entry without closures, enums or `Stringable` objects.
     * @param bool $encode Whether to HTML-encode string values.
     *
     * @return string Attribute text of the entry.
     */
    private static function normalizeEntry(mixed $value, bool $encode): string
    {
        if (is_string($value)) {
            return $encode ? Encode::value($value) : $value;
        }

        return is_int($value) || is_float($value)
            ? (string) $value
            : json_encode($value, $encode ? self::JSON_FLAGS : self::JSON_FLAGS_RAW);
    }

    /**
     * Normalizes style attribute values into a CSS declaration string.
     *
     * @param mixed[] $values Associative array of CSS property-value pairs.
     * @param bool $encode Whether to HTML-encode string values.
     *
     * @return string CSS declaration string, or empty string if no styles.
     */
    private static function normalizeStyleValue(array $values, bool $encode): string
    {
        $result = '';

        foreach ($values as $n => $v) {
            if ($v !== null) {
                $prop = $encode ? Encode::value($n) : $n;
                $val = self::normalizeEntry($v, $encode);

                if ($val !== '') {
                    $result .= "{$prop}: {$val}; ";
                }
            }
        }

        return rtrim($result);
    }

    /**
     * Resolves the closures, enums and `Stringable` objects of a value, at any depth.
     *
     * Strings are returned as they are. They are HTML-encoded only where they become attribute text, so a string inside
     * an array that is rendered as JSON keeps its value.
     *
     * @param mixed $value Value to resolve.
     *
     * @return mixed Scalar, `null`, or an array of resolved values.
     */
    private static function resolveValue(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(self::resolveValue(...), $value);
        }

        if ($value instanceof Closure) {
            return self::resolveValue($value());
        }

        return Enum::normalizeValue($value);
    }

    /**
     * Sorts HTML attributes by predefined priority for consistent output order.
     *
     * Reorders the provided associative array of attribute names and values according to the {@see ORDER_MAP} priority
     * mapping.
     *
     * Attributes with a defined priority are sorted before those without ensuring that commonly used attributes (such
     * as `class`, `id`, `name`, etc.) appear first in the rendered HTML output.
     *
     * Attributes not present in the priority map are ordered after the prioritized attributes, preserving their
     * original order among themselves.
     *
     * The prioritized attributes are returned in the order in which {@see ORDER_MAP} declares them, so its entries must
     * be declared in ascending priority order.
     *
     * @param mixed[] $attributes Associative array of attribute names and values to sort.
     *
     * @return mixed[] Sorted an associative array of attributes, ready for rendering.
     */
    private static function sortAttributes(array $attributes): array
    {
        if (count($attributes) < 2) {
            // @infection-ignore-all equivalent: sorting fewer than two attributes returns them unchanged.
            return $attributes;
        }

        return array_replace(array_intersect_key(self::ORDER_MAP, $attributes), $attributes);
    }
}
