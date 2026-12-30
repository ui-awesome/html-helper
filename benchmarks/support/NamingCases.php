<?php

declare(strict_types=1);

namespace uiawesome\html\helper\benchmarks\support;

use uiawesome\html\helper\Naming;

/**
 * Cases of {@see Naming}: form models and properties, each with the names and ids it must return.
 *
 * {@see Corpus} for the name, the runner and the repetitions of each case.
 */
final class NamingCases
{
    /**
     * Pairs of property names, plain and already arrayable.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function arrayableName(): array
    {
        return [
            [
                'tags',
                'tags[]',
            ],
            [
                'files[]',
                'files[]',
            ],
            [
                'roles',
                'roles[]',
            ],
        ];
    }

    /**
     * Pairs of form models and properties: plain, tabular, nested, arrayable, without a form model and multibyte.
     *
     * @return list<array{mixed, mixed}>
     */
    public static function inputNameId(): array
    {
        return [
            [
                [
                    'LoginForm',
                    'username',
                    false,
                    'username',
                ],
                [
                    'LoginForm[username]',
                    'loginform-username',
                ],
            ],
            [
                [
                    'Order',
                    '[0]quantity',
                    false,
                    '[0]quantity',
                ],
                [
                    'Order[0][quantity]',
                    'order-0-quantity',
                ],
            ],
            [
                [
                    'Post',
                    'tags',
                    true,
                    'tags',
                ],
                [
                    'Post[tags][]',
                    'post-tags',
                ],
            ],
            [
                [
                    '',
                    'search',
                    false,
                    'search',
                ],
                [
                    'search',
                    'search',
                ],
            ],
            [
                [
                    'Profile',
                    'address[city]',
                    false,
                    'address[city]',
                ],
                [
                    'Profile[address][city]',
                    'profile-address-city',
                ],
            ],
            [
                [
                    'Événement',
                    'titre_principal',
                    false,
                    'titre_principal',
                ],
                [
                    'Événement[titre_principal]',
                    'événement-titre_principal',
                ],
            ],
            [
                [
                    'Form',
                    'items[0][label.text]',
                    false,
                    'items[0][label.text]',
                ],
                [
                    'Form[items][0][label.text]',
                    'form-items-0-label-text',
                ],
            ],
        ];
    }

    /**
     * Makes property names arrayable.
     *
     * @param list<mixed> $batch Property names, one per call.
     *
     * @return list<string> Arrayable name of each call.
     */
    public static function runArrayableName(array $batch): array
    {
        $results = [];

        foreach ($batch as $name) {
            /**
             * @var string $name
             */
            $results[] = Naming::generateArrayableName($name);
        }

        return $results;
    }

    /**
     * Generates input names and ids from a form model and a property.
     *
     * @param list<mixed> $batch Form model, property, arrayable flag and property of the id of each call.
     *
     * @return list<array{string, string}> Input name and id of each call.
     */
    public static function runInputNameId(array $batch): array
    {
        $results = [];

        foreach ($batch as $item) {
            /**
             * @var array{string, string, bool, string} $item
             */
            [$formModel, $property, $arrayable, $idProperty] = $item;

            // The id call gets its own property string: sharing one would skip its UTF-8 check.
            $results[] = [
                Naming::generateInputName($formModel, $property, $arrayable),
                Naming::generateInputId($formModel, $idProperty),
            ];
        }

        return $results;
    }
}
