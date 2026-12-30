<?php

declare(strict_types=1);

namespace uiawesome\html\helper;

use InvalidArgumentException;
use Random\RandomException;
use uiawesome\html\helper\exception\Message;

use function bin2hex;
use function mb_strtolower;
use function preg_match;
use function random_bytes;
use function str_ends_with;
use function str_replace;

/**
 * Provides helpers for form names and element IDs.
 */
final class Naming
{
    /**
     * Ensure a form property name is arrayable (ends with `[]`).
     *
     * Returns the original name if it already ends with `[]`, otherwise appends `[]` to make it arrayable for tabular
     * or multiple-value inputs.
     *
     * @param string $name Base property name.
     *
     * @return string Arrayable property name.
     */
    public static function generateArrayableName(string $name): string
    {
        return str_ends_with($name, '[]') === false
            ? "{$name}[]"
            : $name;
    }

    /**
     * Generate a random identifier suitable for use as an HTML `id` attribute.
     *
     * Appends 16 lowercase hexadecimal characters to the prefix: 64 bits from the cryptographically secure generator of
     * PHP. The result does not depend on the clock, the process, or earlier calls.
     *
     * @param string $prefix Prefix to prepend, used as given. The random part may start with a digit, so a CSS selector for
     * the identifier needs a prefix that starts with a letter.
     *
     * @throws RandomException if the system provides no source of randomness.
     *
     * @return string Prefix followed by 16 characters from `0-9a-f`.
     */
    public static function generateId(string $prefix = 'id-'): string
    {
        return $prefix . bin2hex(random_bytes(8));
    }

    /**
     * Generate an input element id from a form model and property name.
     *
     * Produces a deterministic id by lowercasing the generated input name and replacing array and bracket characters
     * with hyphens, ensuring the result is suitable for use as an HTML `id` attribute.
     *
     * @param string $formModel Form model name (may be empty for non-tabular inputs).
     * @param string $property Property name or complex property notation (for example `items[0][name]`).
     * @param string $charset Character set used by `mb_strtolower` (default: `UTF-8`).
     *
     * @return string Generated id string safe for use in HTML attributes.
     */
    public static function generateInputId(
        string $formModel = '',
        string $property = '',
        string $charset = 'UTF-8',
    ): string {
        $name = mb_strtolower(self::generateInputName($formModel, $property), $charset);

        return str_replace(['[]', '][', '[', ']', ' ', '.'], ['', '-', '-', '', '-', '-'], $name);
    }

    /**
     * Generate a fully-qualified input name for form fields.
     *
     * Builds a form input `name` value from a form model and a property. Supports arrayable properties and tabular
     * inputs by parsing property prefixes and suffixes.
     *
     * @param string $formModel Name of the form model (may be empty for simple inputs).
     * @param string $property Property name or complex property notation.
     * @param bool $arrayable Whether to force the resulting name to be arrayable (append `[]`).
     *
     * @throws InvalidArgumentException if a tabular input is requested and the form model name is empty.
     *
     * @return string Generated input name suitable for use in HTML form `name` attributes.
     */
    public static function generateInputName(string $formModel, string $property, bool $arrayable = false): string
    {
        if ($arrayable === true) {
            $property = self::generateArrayableName($property);
        }

        $data = self::parseProperty($property);

        if ($formModel === '' && $data['prefix'] === '') {
            return $property;
        }

        if ($formModel !== '') {
            return $formModel . $data['prefix'] . '[' . $data['name'] . ']' . $data['suffix'];
        }

        throw new InvalidArgumentException(
            Message::FORM_MODEL_NAME_CANNOT_BE_EMPTY->getMessage(),
        );
    }

    /**
     * Parse a complex property notation into discrete components.
     *
     * Parses property expressions used in tabular and nested inputs into an associative array with keys `name`,
     * `prefix` and `suffix`. The result is used to compose fully-qualified input names.
     *
     * @param string $property Property expression to parse.
     *
     * @throws InvalidArgumentException if the property cannot be matched to the expected token pattern.
     *
     * @return array{name: string, prefix: string, suffix: string} Parsed property components.
     */
    private static function parseProperty(string $property): array
    {
        if (preg_match('/^(|.*])([\w.+\-_]+)(\[.*|)$/uD', $property, $matches) !== 1) {
            throw new InvalidArgumentException(
                Message::CANNOT_PARSE_PROPERTY->getMessage($property),
            );
        }

        return [
            'name' => $matches[2],
            'prefix' => $matches[1],
            'suffix' => $matches[3],
        ];
    }
}
