<?php

declare(strict_types=1);

namespace uiawesome\html\helper;

use Closure;
use InvalidArgumentException;
use uiawesome\html\helper\exception\Message;
use UnitEnum;

use function array_key_exists;
use function is_array;
use function is_bool;
use function is_string;
use function preg_match;
use function str_starts_with;

/**
 * Provides operations for associative HTML attribute bags.
 *
 * A bag holds every attribute under its full name. A group such as `['aria' => ['label' => 'Close']]` is stored as
 * `aria-label`, so both forms are the same attribute and the last value wins.
 */
final class AttributeBag
{
    /**
     * Attributes whose array value is a group of attributes, with the prefix of their names.
     *
     * @internal Shared with {@see Attributes}.
     */
    public const array GROUPS = [
        'aria' => 'aria-',
        'data' => 'data-',
        'data-ng' => 'data-ng-',
        'ng' => 'ng-',
        'on' => 'on',
    ];

    /**
     * Returns an attribute value by key.
     *
     * @param mixed[] $attributes Attribute bag.
     * @param string|UnitEnum $key Attribute key.
     * @param mixed $default Default value when key is not present.
     * @param string $prefix Prefix to ensure (for example, `aria-`, `data-`, `on`).
     *
     * @throws InvalidArgumentException if normalized key is not a non-empty `string`.
     *
     * @return mixed Attribute value or default.
     */
    public static function get(
        array $attributes,
        string|UnitEnum $key,
        mixed $default = null,
        string $prefix = '',
    ): mixed {
        $normalizedKey = self::normalizeKey($key, $prefix);

        return array_key_exists($normalizedKey, $attributes)
            ? $attributes[$normalizedKey]
            : $default;
    }

    /**
     * Normalizes an attribute key ensuring it has a specific prefix.
     *
     * Returns the key unchanged when it already has the prefix.
     *
     * @param mixed $key Key to normalize. Accepts strings, Stringable objects, or UnitEnum cases.
     * @param string $prefix Prefix to ensure (for example, `aria-`, `data-`, `on`).
     *
     * @throws InvalidArgumentException if the key is empty, not a `string`, or cannot be normalized to a `string`.
     *
     * @return string Normalized key with the prefix ensured.
     */
    public static function normalizeKey(mixed $key, string $prefix): string
    {
        $normalizedKey = is_string($key) ? $key : Enum::normalizeValue($key);

        if ($normalizedKey === '' || is_string($normalizedKey) === false) {
            throw new InvalidArgumentException(
                Message::KEY_MUST_BE_NON_EMPTY_STRING->getMessage(),
            );
        }

        if (str_starts_with($normalizedKey, $prefix) === false) {
            return "{$prefix}{$normalizedKey}";
        }

        return $normalizedKey;
    }

    /**
     * Removes an attribute from the bag.
     *
     * @param mixed[] $attributes Attribute bag to update in place.
     * @param string|UnitEnum $key Attribute key.
     * @param string $prefix Prefix to ensure (for example, `aria-`, `data-`, `on`).
     *
     * @throws InvalidArgumentException if normalized key is not a non-empty `string`.
     */
    public static function remove(array &$attributes, string|UnitEnum $key, string $prefix = ''): void
    {
        $normalizedKey = self::normalizeKey($key, $prefix);

        unset($attributes[$normalizedKey]);
    }

    /**
     * Replaces all attributes in the bag.
     *
     * @param mixed[] $attributes Attribute bag to replace in place.
     * @param mixed[] $values Values to set after clearing the bag.
     * @param string $prefix Prefix to ensure (for example, `aria-`, `data-`, `on`).
     *
     * @throws InvalidArgumentException if any key normalization fails.
     */
    public static function replace(array &$attributes, array $values, string $prefix = ''): void
    {
        $replacement = [];

        self::setMany($replacement, $values, $prefix);

        $attributes = $replacement;
    }

    /**
     * Sets a plain attribute key/value pair.
     *
     * An array for `aria`, `data`, `data-ng`, `ng` or `on` sets each attribute of the group and keeps the others.
     *
     * @param mixed[] $attributes Attribute bag to update in place.
     * @param string|UnitEnum $key Attribute key to normalize.
     * @param mixed $value Attribute value. Use `null` to remove the attribute.
     * @param string $prefix Prefix to ensure (for example, `aria-`, `data-`, `on`).
     *
     * @throws InvalidArgumentException if key normalization fails.
     */
    public static function set(array &$attributes, string|UnitEnum $key, mixed $value, string $prefix = ''): void
    {
        $normalizedKey = self::normalizeKey($key, $prefix);

        if ($value instanceof Closure) {
            $value = $value();
        }

        if ($value === null) {
            unset($attributes[$normalizedKey]);

            return;
        }

        if (is_array($value) && isset(self::GROUPS[$normalizedKey])) {
            foreach ($value as $name => $item) {
                // an empty name is not valid; a member named like a group, such as `ng` in `data`, is that group
                self::set($attributes, self::memberName((string) $name, self::GROUPS[$normalizedKey]), $item);
            }

            return;
        }

        if (is_bool($value) && self::shouldStoreBooleanAsString($normalizedKey)) {
            $value = $value ? 'true' : 'false';
        }

        $attributes[$normalizedKey] = $value;
    }

    /**
     * Sets multiple plain attributes.
     *
     * @param mixed[] $attributes Attribute bag to update in place.
     * @param mixed[] $values Values to set.
     * @param string $prefix Prefix to ensure (for example, `aria-`, `data-`, `on`).
     *
     * @throws InvalidArgumentException if a key is not a non-empty `string`.
     */
    public static function setMany(array &$attributes, array $values, string $prefix = ''): void
    {
        foreach ($values as $key => $value) {
            if (is_string($key) === false) {
                throw new InvalidArgumentException(
                    Message::KEY_MUST_BE_NON_EMPTY_STRING->getMessage(),
                );
            }

            self::set($attributes, $key, $value, $prefix);
        }
    }

    /**
     * Returns the full name of a member of a group, such as `data-id` for `id` in `data`.
     *
     * Adds the prefix of the group, even to a name that starts with it. An event name that already starts with `on` is
     * kept, and so is an empty name, which is not valid.
     *
     * `Attributes::render()` names a member the same way, with its own copy of this rule on its hot path.
     *
     * @param string $name Name of the member as written in the group.
     * @param string $prefix Prefix of the group from {@see GROUPS}.
     *
     * @return string Full attribute name.
     */
    private static function memberName(string $name, string $prefix): string
    {
        return $name === '' || ($prefix === 'on' && str_starts_with($name, 'on')) ? $name : "{$prefix}{$name}";
    }

    /**
     * Determines whether boolean values must be kept as literal strings.
     *
     * @param string $key Normalized attribute key.
     *
     * @return bool `true` if the key indicates a boolean attribute that should be stored as a string, `false`
     * otherwise.
     */
    private static function shouldStoreBooleanAsString(string $key): bool
    {
        return preg_match('/^(aria-|data-|data-ng-|ng-|on)/', $key) === 1;
    }
}
