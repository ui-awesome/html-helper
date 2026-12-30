<?php

declare(strict_types=1);

namespace uiawesome\html\helper;

use InvalidArgumentException;
use Stringable;
use uiawesome\html\helper\exception\Message;
use UnitEnum;

use function array_unique;
use function explode;
use function get_debug_type;
use function implode;
use function is_array;
use function is_int;
use function is_string;
use function preg_match;
use function preg_split;
use function strpbrk;

/**
 * Provides merging and validation for HTML `class` attributes.
 */
final class CSSClass
{
    /**
     * Matches a class list whose names are separated by one space each, with no whitespace around it.
     *
     * Most lists are written this way, and {@see normalizeClasses()} splits them on the space, which costs less than a
     * pattern for a long list such as one of Tailwind.
     */
    private const string TIDY_LIST_PATTERN = '/^[^' . self::WHITESPACE . ']++(?: [^' . self::WHITESPACE . ']++)*+$/D';
    /**
     * ASCII whitespace, the only separator of class names in HTML.
     *
     * @see https://infra.spec.whatwg.org/#ascii-whitespace
     */
    private const string WHITESPACE = "\t\n\f\r ";

    /**
     * Adds one or more CSS classes to an attribute array.
     *
     * Replaces the existing `class` attribute when `$override` is `true`; otherwise merges unique class names. Changes
     * nothing when `$classes` holds no class name.
     *
     * A `string` or `Stringable` is a list of class names separated by ASCII whitespace. An enum and each item of an
     * array is one class name. Any other character is accepted, as in HTML. The names are stored as given:
     * {@see Attributes::render()} encodes them.
     *
     * @param mixed[] $attributes Attribute array to modify. Passed by reference and updated in place.
     * @param mixed[]|string|Stringable|UnitEnum|null $classes Classes to add. An array item that is `null`, `false` or
     * empty is skipped.
     * @param bool $override Whether to override (`true`) or merge (`false`, default) with existing classes.
     *
     * @throws InvalidArgumentException if an enum or an array item is not one class name.
     */
    public static function add(
        array &$attributes,
        array|string|Stringable|UnitEnum|null $classes,
        bool $override = false,
    ): void {
        $names = self::normalizeClasses($classes);

        if ($names === []) {
            return;
        }

        if ($override === false) {
            $existing = isset($attributes['class']) ? self::normalizeClasses($attributes['class']) : [];
            $names = array_unique([...$existing, ...$names]);
        }

        $attributes['class'] = implode(' ', $names);
    }

    /**
     * Returns the class names of a value as text, each one once and separated by a space.
     *
     * @internal {@see Attributes::merge()} calls it.
     *
     * @param mixed $classes Class value in any form that {@see add()} accepts.
     *
     * @throws InvalidArgumentException if an enum or an array item is not one class name.
     *
     * @return string Class names, not HTML-encoded, or an empty string without any.
     */
    public static function toString(mixed $classes): string
    {
        return implode(' ', array_unique(self::normalizeClasses($classes)));
    }

    /**
     * Normalizes a class value into its class names.
     *
     * @param mixed $classes Class value in any form that {@see add()} accepts.
     *
     * @throws InvalidArgumentException if an enum or an array item is not one class name.
     *
     * @return list<string> Class names, not HTML-encoded.
     */
    private static function normalizeClasses(mixed $classes): array
    {
        if ($classes instanceof Stringable) {
            $classes = (string) $classes;
        }

        if (is_string($classes)) {
            $names = preg_match(self::TIDY_LIST_PATTERN, $classes) === 1
                ? explode(' ', $classes)
                : preg_split('/[' . self::WHITESPACE . ']+/', $classes, -1, PREG_SPLIT_NO_EMPTY);

            // `false` reports a PCRE failure, which this pattern cannot cause
            return $names === false ? [] : $names;
        }

        $names = [];

        foreach (is_array($classes) ? $classes : [$classes] as $item) {
            $name = is_string($item) ? $item : Enum::normalizeValue($item);

            if ($name === null || $name === false || $name === '') {
                continue;
            }

            if (is_int($name)) {
                $name = (string) $name;
            }

            if (is_string($name) === false || strpbrk($name, self::WHITESPACE) !== false) {
                throw new InvalidArgumentException(
                    Message::INVALID_CLASS_NAME->getMessage(is_string($name) ? $name : get_debug_type($name)),
                );
            }

            $names[] = $name;
        }

        return $names;
    }
}
