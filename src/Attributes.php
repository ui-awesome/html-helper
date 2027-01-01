<?php

declare(strict_types=1);

namespace uiawesome\html\helper;

use Closure;
use InvalidArgumentException;
use Stringable;
use uiawesome\html\helper\exception\Message;

use function array_intersect_key;
use function array_key_exists;
use function array_map;
use function array_replace;
use function count;
use function implode;
use function is_array;
use function is_bool;
use function is_float;
use function is_int;
use function is_scalar;
use function is_string;
use function json_encode;
use function preg_match;
use function rtrim;
use function str_starts_with;

/**
 * Provides merging, normalization and rendering for HTML attribute arrays.
 */
final class Attributes
{
    /**
     * Regular expression for attribute names in ASCII.
     *
     * Excludes the characters that the HTML syntax excludes: controls, space, `"`, `'`, `>`, `/` and `=`. Also excludes
     * `<`, which an HTML parser reports as an error, and a name that is only the prefix `aria-` or `data-`.
     *
     * @see https://html.spec.whatwg.org/multipage/syntax.html#attributes-2
     * @see https://html.spec.whatwg.org/multipage/dom.html#custom-data-attribute
     */
    private const string ASCII_NAME_PATTERN = '~^(?!(?i:aria|data)-$)[^\x00-\x20"\'<>/=\x7F-\xFF]+$~D';
    /**
     * Keywords for `false` and `true` in the enumerated attributes whose keywords are such a pair.
     *
     * They are not boolean attributes: `draggable` without a value is not valid, and an omitted `autocorrect` means `on`.
     *
     * @see https://html.spec.whatwg.org/multipage/common-microsyntaxes.html#keywords-and-enumerated-attributes
     */
    private const array BOOLEAN_KEYWORDS = [
        'autocomplete' => [
            'off',
            'on',
        ],
        'autocorrect' => [
            'off',
            'on',
        ],
        'contenteditable' => [
            'false',
            'true',
        ],
        'draggable' => [
            'false',
            'true',
        ],
        'spellcheck' => [
            'false',
            'true',
        ],
        'translate' => [
            'no',
            'yes',
        ],
        'writingsuggestions' => [
            'false',
            'true',
        ],
    ];
    /**
     * Attributes that are rendered when their value is an empty string, which omits any other attribute.
     *
     * Their standard gives the empty string a meaning that a missing attribute does not have, and no keyword for it:
     * - `alt`: the image is decorative.
     * - `headers`: the cell has no header cells. Without the attribute, its position in the table gives them.
     * - `href`: the link leads to the document itself. Without the attribute, `<a>` is not a link.
     * - `lang` and `xml:lang`: the language is unknown. Without the attribute, it is the one of the parent.
     * - `sandbox`: the frame has every restriction. Without the attribute, it has none.
     * - `value`: the value is empty. Without the attribute, it is the text of the `<option>`, or `on` for a checkbox.
     *
     * @see https://html.spec.whatwg.org/multipage/images.html#alt
     * @see https://html.spec.whatwg.org/multipage/tables.html#attr-tdth-headers
     * @see https://html.spec.whatwg.org/multipage/links.html#attr-hyperlink-href
     * @see https://html.spec.whatwg.org/multipage/dom.html#attr-lang
     * @see https://www.w3.org/TR/xml/#sec-lang-tag
     * @see https://html.spec.whatwg.org/multipage/iframe-embed-object.html#attr-iframe-sandbox
     * @see https://html.spec.whatwg.org/multipage/form-elements.html#attr-option-value
     */
    private const array EMPTY_VALUES = [
        'alt' => true,
        'headers' => true,
        'href' => true,
        'lang' => true,
        'sandbox' => true,
        'value' => true,
        'xml:lang' => true,
    ];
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
        'ng' => 35,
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
     * Regular expression for attribute names with a character outside ASCII.
     *
     * Excludes the characters that {@see ASCII_NAME_PATTERN} excludes, the other controls and the noncharacters. It is
     * separate because it needs a UTF-8 check, which the common names do not pay for.
     *
     * @see https://infra.spec.whatwg.org/#noncharacter
     */
    private const string UNICODE_NAME_PATTERN = <<<'REGEX'
        ~^
        (?![\x{0}-\x{7F}]+$)
        [^
            \x{0}-\x{20}"'<>/=\x{7F}-\x{9F}
            \x{FDD0}-\x{FDEF}\x{FFFE}\x{FFFF}\x{1FFFE}\x{1FFFF}\x{2FFFE}\x{2FFFF}\x{3FFFE}\x{3FFFF}\x{4FFFE}\x{4FFFF}
            \x{5FFFE}\x{5FFFF}\x{6FFFE}\x{6FFFF}\x{7FFFE}\x{7FFFF}\x{8FFFE}\x{8FFFF}\x{9FFFE}\x{9FFFF}\x{AFFFE}\x{AFFFF}
            \x{BFFFE}\x{BFFFF}\x{CFFFE}\x{CFFFF}\x{DFFFE}\x{DFFFF}\x{EFFFE}\x{EFFFF}\x{FFFFE}\x{FFFFF}\x{10FFFE}\x{10FFFF}
        ]+
        $~uxxD
        REGEX;

    /**
     * Merges arrays of HTML attributes, in order.
     *
     * Classes accumulate, the last value of any other attribute wins, and `null` removes the attribute. A boolean under
     * a full name, also one that a closure returns, becomes the keyword that {@see render()} writes for it, such as
     * `true` for an `aria-*` attribute, or stays a boolean, so {@see render()} writes the merged attributes as it
     * writes the given ones. An empty string
     * wins as any other value does, and {@see render()} then omits the attribute as {@see normalizeAttributes()}
     * describes. The result has the full names, so `['aria' => ['label' => 'Close']]` replaces an `aria-label`.
     *
     * @param mixed[] ...$layers Associative arrays of attribute names and values.
     *
     * @throws InvalidArgumentException if a name is not a non-empty `string`, or a class is not valid as
     * {@see CSSClass::add()} describes.
     *
     * @return mixed[] Merged attributes, without `null` values.
     */
    public static function merge(array ...$layers): array
    {
        $merged = [];
        $classes = '';

        foreach ($layers as $layer) {
            foreach ($layer as $name => $value) {
                while ($value instanceof Closure) {
                    // `render()` calls a closure until it has a value, so the merge reads the same one
                    $value = $value();
                }

                if ($name === 'class') {
                    // the names of all the layers are read once, below
                    $classes = $value === null
                        ? ''
                        : "{$classes} " . (is_string($value) ? $value : CSSClass::toString($value));
                    $merged['class'] = '';
                } elseif (is_bool($value) && is_string($name) && $name !== '') {
                    // a boolean is read as `render()` reads it, so the merge does not change the markup
                    $merged[$name] = self::booleanValue($name, $value);
                } else {
                    AttributeBag::setMany($merged, [$name => $value]);
                }
            }
        }

        if (isset($merged['class'])) {
            $merged['class'] = CSSClass::toString($classes);

            if ($merged['class'] === '') {
                unset($merged['class']);
            }
        }

        return $merged;
    }

    /**
     * Normalizes an array of HTML attributes into a flat associative array with processed values.
     *
     * Returns a normalized array instead of an HTML string.
     *
     * `null` and an empty string omit an attribute, but `alt`, `headers`, `href`, `lang`, `sandbox`, `value` and
     * `xml:lang` keep the empty string, which has a meaning there.
     *
     * `false` omits an attribute and `true` renders it without a value, except in `aria-*` attributes and in `aria`,
     * `data`, `ng` and `on` arrays, where a boolean becomes the text `true` or `false`, and in the
     * enumerated attributes `autocomplete` and `autocorrect` (`on` or `off`), `contenteditable`, `draggable`,
     * `spellcheck` and `writingsuggestions` (`true` or `false`) and `translate` (`yes` or `no`).
     *
     * When an array has an attribute both in a group and under its full name, the last one wins.
     *
     * @param mixed[] $attributes Associative array of attribute names and values.
     * @param bool $encode Whether to HTML-encode `string` values.
     *
     * @throws InvalidArgumentException if a name is not valid in HTML, or a value has an unsupported type.
     *
     * @return array<string, bool|string> Flat associative array with normalized values. Boolean attributes may return
     * `true`.
     */
    public static function normalizeAttributes(array $attributes, bool $encode = true): array
    {
        $normalized = [];
        $both = [];

        foreach (self::sortAttributes($attributes) as $key => $values) {
            $name = self::checkName($key);

            // plain strings need no normalization beyond encoding
            $processed = is_string($values)
                ? ($encode ? Encode::value($values) : $values)
                : self::normalizeAttributeValue($name, $values, $encode);

            if (is_array($processed)) {
                foreach ($processed as $expandedName => $value) {
                    if (array_key_exists($expandedName, $attributes) && $expandedName !== $key) {
                        // the attribute is also there under its full name: decided below, once all are read
                        $both[$expandedName] = [$key, $value];
                    } elseif ($value !== '') {
                        $normalized[$expandedName] = $value;
                    }
                }
            } elseif ($processed !== null && ($processed !== '' || isset(self::EMPTY_VALUES[$name]))) {
                $normalized[$name] = $processed;
            }
        }

        if ($both !== []) {
            $groups = [];

            // the form written last wins, as in a bag: a group replaces a full name that was written before it
            foreach ($attributes as $key => $values) {
                if (is_string($key) && isset($both[$key]) && isset($groups[$both[$key][0]]) === false) {
                    if ($both[$key][1] === '') {
                        unset($normalized[$key]);
                    } else {
                        $normalized[$key] = $both[$key][1];
                    }
                }

                $groups[$key] = $key;
            }
        }

        return $normalized;
    }

    /**
     * Renders an array of HTML attributes into a string.
     *
     * Validates names, normalizes values as {@see normalizeAttributes()} describes, and returns attributes in a stable
     * order.
     *
     * @param mixed[] $attributes Associative array of attribute names and values.
     *
     * @throws InvalidArgumentException if a name is not valid in HTML, or a value has an unsupported type.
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
     * Returns what a boolean means for an attribute: the keyword of an enumerated or `aria-*` attribute, such as
     * `draggable="false"`, or the boolean itself for any other one.
     *
     * {@see normalizeAttributeValue()} reads a boolean the same way, with its own copy of this rule on its hot path.
     *
     * @param string $name Full attribute name.
     * @param bool $value Boolean value of the attribute.
     *
     * @return bool|string Keyword to write, or the boolean when the attribute is present without a value or absent.
     */
    private static function booleanValue(string $name, bool $value): bool|string
    {
        return match (true) {
            isset(self::BOOLEAN_KEYWORDS[$name]) => self::BOOLEAN_KEYWORDS[$name][$value ? 1 : 0],
            str_starts_with($name, 'aria-') => $value ? 'true' : 'false',
            default => $value,
        };
    }

    /**
     * Returns an attribute name that is valid in HTML.
     *
     * @param int|string $name Attribute name. An `int` is the position of a list entry, which has no name.
     *
     * @throws InvalidArgumentException if the name matches neither {@see ASCII_NAME_PATTERN} nor
     * {@see UNICODE_NAME_PATTERN}.
     *
     * @return string Attribute name, unchanged.
     */
    private static function checkName(int|string $name): string
    {
        if (
            is_string($name)
            && (
                isset(self::ORDER_MAP[$name])
                || preg_match(self::ASCII_NAME_PATTERN, $name) === 1
                || preg_match(self::UNICODE_NAME_PATTERN, $name) === 1
            )
        ) {
            return $name;
        }

        throw new InvalidArgumentException(
            Message::INVALID_ATTRIBUTE_NAME->getMessage($name),
        );
    }

    /**
     * Expands a group of attributes, such as `data`, into flat key-value pairs.
     *
     * @param mixed[] $values Associative array of attribute names without the prefix, and their values.
     * @param string $prefix Prefix of the group with its separator (for example, `data-`, `aria-`, `on`).
     * @param bool $encode Whether to HTML-encode string values.
     *
     * @throws InvalidArgumentException if a name is empty or not valid in HTML.
     *
     * @return array<string, string> Associative array of expanded attribute key-value pairs, with an empty string for
     * `null`.
     */
    private static function expandGroup(array $values, string $prefix, bool $encode): array
    {
        $result = [];

        foreach ($values as $key => $value) {
            $name = (string) $key;

            // named as `AttributeBag::memberName()` does, inline because this runs for every member
            if ($name !== '' && ($prefix !== 'on' || str_starts_with($name, 'on') === false)) {
                $name = "{$prefix}{$name}";
            }

            $name = self::checkName($name);

            if (is_string($value)) {
                // most members are text
                $result[$name] = $encode ? Encode::value($value) : $value;
            } elseif (is_array($value) && isset(AttributeBag::GROUPS[$name])) {
                // `on` in the `on` group keeps its name, so its array is that group again, as in a bag
                $result = [
                    ...$result,
                    ...self::expandGroup($value, AttributeBag::GROUPS[$name], $encode),
                ];
            } else {
                $result[$name] = $value === null ? '' : self::normalizeEntry($value, $encode);
            }
        }

        return $result;
    }

    /**
     * Normalizes a single attribute value into its processed form.
     *
     * Applies transformation logic based on the attribute name and value type.
     * - Returns `null` for `null` and `false`, which omit the attribute.
     * - Returns `true` for `bool` attributes to distinguish them from `string` values.
     * - Returns `true` or `false` as text for `aria-*`, whose states have no bare form, and the keyword of
     *   {@see BOOLEAN_KEYWORDS} for an enumerated attribute.
     * - Returns a `string` for standard attributes.
     * - Returns an `array` for attributes that expand into multiple keys (like `data-*`).
     *
     * @param string $name Attribute name.
     * @param mixed $values Attribute value to normalize.
     * @param bool $encode Whether to HTML-encode string values.
     *
     * @return array<string, string>|string|true|null Normalized attribute value(s).
     */
    private static function normalizeAttributeValue(string $name, mixed $values, bool $encode): array|string|true|null
    {
        $values = self::resolveValue($values);

        if (is_bool($values)) {
            // the rule of `booleanValue()`, inline because this runs for every attribute
            if (isset(self::BOOLEAN_KEYWORDS[$name])) {
                return self::BOOLEAN_KEYWORDS[$name][$values ? 1 : 0];
            }

            if (str_starts_with($name, 'aria-')) {
                return $values ? 'true' : 'false';
            }
        }

        if ($values === null || $values === false) {
            return null;
        }

        if ($values === true) {
            return true;
        }

        if (is_array($values)) {
            return match (true) {
                $name === 'class' => self::normalizeClassValue($values, $encode),
                $name === 'style' => self::normalizeStyleValue($values, $encode),
                isset(AttributeBag::GROUPS[$name])
                    => self::expandGroup($values, AttributeBag::GROUPS[$name], $encode),
                default => json_encode($values, $encode ? self::JSON_FLAGS : self::JSON_FLAGS_RAW),
            };
        }

        // text and numbers are written as in a group, so both forms of an attribute give the same result
        return self::normalizeEntry($values, $encode);
    }

    /**
     * Normalizes class attribute values into a space-separated string.
     *
     * Skips an item without text, such as `null`.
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
        $items = [];

        foreach ($values as $value) {
            $item = Enum::normalizeValue($value);
            $text = is_array($item) ? json_encode($item, self::JSON_FLAGS) : (string) $item;

            if ($text !== '') {
                $items[] = $text;
            }
        }

        $classes = implode(' ', $items);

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

        return is_scalar($value)
            ? $value
            : Enum::normalizeValue($value);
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
