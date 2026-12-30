<?php

declare(strict_types=1);

namespace uiawesome\html\helper\tests\provider;

use uiawesome\html\helper\exception\Message;

/**
 * Data provider for {@see \uiawesome\html\helper\tests\MessageTest} test cases.
 */
final class MessageProvider
{
    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function contract(): array
    {
        return [
            'public surface' => [
                [
                    'CANNOT_PARSE_PROPERTY' => "Property name '%s' must contain word characters only.",
                    'FORM_MODEL_NAME_CANNOT_BE_EMPTY' => 'Form model name cannot be empty for tabular inputs.',
                    'INVALID_ATTRIBUTE_NAME' => "Attribute name '%s' is not valid.",
                    'INVALID_CLASS_NAME' => "Class name must be a string without whitespace; '%s' given.",
                    'KEY_MUST_BE_NON_EMPTY_STRING' => 'Key must be a non-empty string.',
                    'VALUE_NOT_IN_LIST' => "Value '%s' is not in the list of valid values for '%s': '%s'.",
                    'VALUE_SHOULD_BE_ARRAY_SCALAR_NULL_ENUM' => "Value should be of type 'array', 'scalar', 'null', "
                        . "or 'enum'; '%s' given.",
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{Message, list<int|string>, string}>
     */
    public static function getMessage(): array
    {
        return [
            'multiple placeholders' => [
                Message::VALUE_NOT_IN_LIST,
                [
                    'blue',
                    'color',
                    "red', 'green",
                ],
                "Value 'blue' is not in the list of valid values for 'color': 'red', 'green'.",
            ],
            'no placeholders' => [
                Message::KEY_MUST_BE_NON_EMPTY_STRING,
                [],
                'Key must be a non-empty string.',
            ],
            'single placeholder' => [
                Message::CANNOT_PARSE_PROPERTY,
                ['user-name'],
                "Property name 'user-name' must contain word characters only.",
            ],
            'unsupported type placeholder' => [
                Message::VALUE_SHOULD_BE_ARRAY_SCALAR_NULL_ENUM,
                ['stdClass'],
                "Value should be of type 'array', 'scalar', 'null', or 'enum'; 'stdClass' given.",
            ],
        ];
    }
}
