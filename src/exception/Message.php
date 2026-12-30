<?php

declare(strict_types=1);

namespace uiawesome\html\helper\exception;

use function sprintf;

/**
 * Represents error message templates for attribute exceptions.
 *
 * Use {@see Message::getMessage()} to format the template with `sprintf()` arguments.
 */
enum Message: string
{
    /**
     * Indicates that a property expression cannot be parsed.
     */
    case CANNOT_PARSE_PROPERTY = "Property name '%s' must contain word characters only.";

    /**
     * Indicates that the form model name is missing for tabular input.
     */
    case FORM_MODEL_NAME_CANNOT_BE_EMPTY = 'Form model name cannot be empty for tabular inputs.';

    /**
     * Indicates that an attribute name breaks the HTML syntax or is a prefix without a name.
     */
    case INVALID_ATTRIBUTE_NAME = "Attribute name '%s' is not valid.";

    /**
     * Indicates that a class name is not one token.
     *
     * The argument is the value, or its type name if it is not text.
     */
    case INVALID_CLASS_NAME = "Class name must be a string without whitespace; '%s' given.";

    /**
     * Indicates that a key is not a non-empty `string`.
     */
    case KEY_MUST_BE_NON_EMPTY_STRING = 'Key must be a non-empty string.';

    /**
     * Indicates that a value is outside the allowed list.
     */
    case VALUE_NOT_IN_LIST = "Value '%s' is not in the list of valid values for '%s': '%s'.";

    /**
     * Indicates that a value type is unsupported.
     *
     * The argument is the type name that `get_debug_type()` returns: the class name for an object.
     */
    case VALUE_SHOULD_BE_ARRAY_SCALAR_NULL_ENUM = "Value should be of type 'array', 'scalar', 'null', or 'enum'; "
        . "'%s' given.";

    /**
     * Returns the formatted message string for the error case.
     *
     * @param int|string ...$argument Values to insert into the message template.
     *
     * @return string Formatted error message with interpolated arguments.
     */
    public function getMessage(int|string ...$argument): string
    {
        return sprintf($this->value, ...$argument);
    }
}
